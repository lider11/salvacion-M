<?php
declare(strict_types=1);
// V3: ampliación del portal canónico, tabla V2 preservada. QA y producción separadas.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function v3reply(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function v3error(int $status, string $error): never { v3reply($status, ['ok'=>false,'error'=>$error]); }
function v3phone(mixed $input): ?string {
    if (!is_string($input) || strlen($input)>25) return null;
    $value=trim($input);
    if (!preg_match('/^\+?[0-9 ()-]+$/D', $value)) return null;
    $digits=preg_replace('/\D/', '', $value);
    if ($value[0]!=='+') return strlen($digits)===10 ? '+57'.$digits : null;
    if (!preg_match('/^[1-9][0-9]{6,14}$/D',$digits)) return null;
    if (str_starts_with($digits,'57') && strlen($digits)!==12) return null;
    return '+'.$digits;
}
function v3uuid(): string {
    $bytes=random_bytes(16); $bytes[6]=chr((ord($bytes[6])&15)|64); $bytes[8]=chr((ord($bytes[8])&63)|128);
    $h=bin2hex($bytes); return substr($h,0,8).'-'.substr($h,8,4).'-'.substr($h,12,4).'-'.substr($h,16,4).'-'.substr($h,20);
}
function v3network(): string {
    $ip=$_SERVER['REMOTE_ADDR']??'';
    if (!is_string($ip)||filter_var($ip,FILTER_VALIDATE_IP)===false) throw new RuntimeException('network');
    $packed=inet_pton($ip);
    if ($packed===false) throw new RuntimeException('network');
    if (strlen($packed)===4) return 'v4:'.bin2hex($packed);
    if (substr($packed,0,12)===str_repeat("\x00",10)."\xff\xff") return 'v4:'.bin2hex(substr($packed,12));
    return 'v6/64:'.bin2hex(substr($packed,0,8));
}
function v3count(PDO $pdo,string $kind,string $hash,string $window): int {
    $q=$pdo->prepare('INSERT INTO request_limits_v2 (kind,token_hash,window_start,request_count) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE request_count=LEAST(request_count+1,32767)');
    $q->execute([$kind,$hash,$window]);
    $q=$pdo->prepare('SELECT request_count FROM request_limits_v2 WHERE kind=? AND token_hash=? AND window_start=?');
    $q->execute([$kind,$hash,$window]); return (int)$q->fetchColumn();
}
// Cerrado por defecto, incluso si el archivo de configuración falta o no es legible.
try {
    $path=realpath(dirname(__DIR__,2).'/private/intake-v3.php');
    $root=realpath($_SERVER['DOCUMENT_ROOT']??'');
    if ($path===false||$root===false||!is_file($path)||!is_readable($path)||str_starts_with($path,rtrim($root,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) v3error(403,'intake_disabled');
    $c=require $path;
    if (!is_array($c)) v3error(403,'intake_disabled');
    $mode=$c['mode']??'disabled';
    if (($c['privacy_version']??'')!=='sm-intake-v3-1.1') v3error(403,'intake_disabled');
    if ($mode==='qa') {
        $presented=$_SERVER['HTTP_X_SM_QA_KEY']??'';
        $expected=$c['qa_key_sha256']??'';
        if (!is_string($presented)||strlen($presented)<32||strlen($presented)>256||!is_string($expected)||!preg_match('/^[a-f0-9]{64}$/D',$expected)||!hash_equals($expected,hash('sha256',$presented))) v3error(403,'intake_disabled');
    } elseif ($mode!=='production'||($c['approved']??false)!==true||str_contains((string)($c['privacy_version']??''),'borrador')) v3error(403,'intake_disabled');
    if (!is_string($c['allowed_origin']??null)||!preg_match('~^https://[a-z0-9.-]+(?::[0-9]+)?$~D',$c['allowed_origin'])||!is_string($c['privacy_version']??null)||!preg_match('/^[A-Za-z0-9_.-]{1,80}$/D',$c['privacy_version'])) v3error(503,'service_unavailable');
    if (!is_string($c['dsn']??null)||!str_starts_with($c['dsn'],'mysql:')||!is_string($c['db_user']??null)||$c['db_user']===''||!is_string($c['db_password']??null)||$c['db_password']===''||!is_string($c['rate_key']??null)||!preg_match('/^[a-fA-F0-9]{64}$/D',$c['rate_key'])) v3error(503,'service_unavailable');
    $key=hex2bin($c['rate_key']);
} catch (Throwable) { v3error(503,'service_unavailable'); }
if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { header('Allow: POST');v3error(405,'method_not_allowed'); }
if (($_SERVER['HTTP_ORIGIN']??'')!==$c['allowed_origin']||!in_array($_SERVER['HTTP_SEC_FETCH_SITE']??'',['','same-origin'],true)) v3error(403,'origin_not_allowed');
if (strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json') v3error(415,'content_type_not_supported');
if ((int)($_SERVER['CONTENT_LENGTH']??0)>4096) v3error(413,'request_too_large');
$raw=file_get_contents('php://input',false,null,0,4097);
if ($raw===false||strlen($raw)>4096) v3error(413,'request_too_large');
try { $decoded=json_decode($raw,false,16,JSON_THROW_ON_ERROR); } catch (JsonException) { v3error(400,'invalid_json'); }
if (!$decoded instanceof stdClass) v3error(400,'invalid_payload');
$d=get_object_vars($decoded);
if (array_diff(array_keys($d),['nombre','email','telefono','ciudad','servicio','descripcion','consentimiento','detalle_consentimiento','privacy_version'])!==[]) v3error(400,'invalid_payload');
foreach (['nombre','email','telefono','ciudad','servicio','descripcion','privacy_version'] as $f) if (array_key_exists($f,$d)&&!is_string($d[$f])) v3error(400,'invalid_payload');
$name=trim($d['nombre']??''); $email=strtolower(trim($d['email']??'')); $phoneRaw=trim($d['telefono']??'');
$phone=$phoneRaw===''?null:v3phone($phoneRaw); $city=trim($d['ciudad']??''); $service=trim($d['servicio']??''); $description=trim($d['descripcion']??'');
$version=$d['privacy_version']??''; $detail=$d['detalle_consentimiento']??false; $hasDetail=$service!==''||$description!=='';
$errors=[];
if (mb_strlen($name,'UTF-8')<3||mb_strlen($name,'UTF-8')>100||!preg_match('/[\p{L}]/u',$name)||!preg_match("/^[\p{L}\p{M} .’'\-]+$/u",$name)) $errors['nombre']='Nombre inválido.';
if (strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors['email']='Correo inválido.';
if ($phoneRaw!==''&&$phone===null) $errors['telefono']='Teléfono inválido.';
if ($city!==''&&(mb_strlen($city,'UTF-8')>100||!preg_match("/^[\p{L}\p{M} .’'\-]+$/u",$city)||!preg_match('/[\p{L}]/u',$city))) $errors['ciudad']='Ciudad inválida.';
if ($service!==''&&!in_array($service,['negacion','medicamentos','citas','incapacidades','eps-ips','reclamacion'],true)) $errors['servicio']='Servicio inválido.';
if (mb_strlen($description,'UTF-8')>500||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u',$description)) $errors['descripcion']='Descripción inválida.';
if (($d['consentimiento']??null)!==true||!hash_equals($c['privacy_version'],$version)) $errors['consentimiento']='Se requiere autorización con la versión vigente.';
if (!is_bool($detail)||($hasDetail&&$detail!==true)) $errors['detalle_consentimiento']='El servicio y la descripción son opcionales; autorízalos expresamente o déjalos en blanco.';
// QA acepta exclusivamente un conjunto de datos ficticios controlados.
if ($mode==='qa'&&(!str_starts_with($name,'Prueba Sintetica')||!preg_match('/^[a-z0-9._+-]+@example\.invalid$/D',$email)||($phone!==null&&!preg_match('/^\+120255501[0-9]{2}$/D',$phone))||!in_array($city,['','Ciudad Prueba'],true)||!in_array($description,['','Consulta administrativa ficticia.'],true))) v3error(422,'synthetic_data_required');
if ($errors!==[]) v3reply(422,['ok'=>false,'error'=>'validation_failed','fields'=>$errors]);
try {
    $network=v3network(); $id=v3uuid();
    $pdo=new PDO($c['dsn'],$c['db_user'],$c['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    $pdo->exec("SET time_zone = '+00:00'"); $pdo->beginTransaction();
    $window=gmdate('Y-m-d H:00:00');
    $n=v3count($pdo,'network',hash_hmac('sha256','network:'.$network,$key),$window);
    $e=v3count($pdo,'email',hash_hmac('sha256','email:'.$email,$key),$window);
    $p=$phone===null?0:v3count($pdo,'phone',hash_hmac('sha256','phone:'.$phone,$key),$window);
    $limitP=max(1,min(30,(int)($c['per_phone_hour']??5))); $limitN=max(1,min(240,(int)($c['per_network_hour']??30)));
    // Contadores de abuso se conservan hasta un día; no almacena IP ni teléfono en claro en la tabla de límites.
    $clean=$pdo->prepare('DELETE FROM request_limits_v2 WHERE window_start < ?'); $clean->execute([gmdate('Y-m-d H:i:s',time()-86400)]);
    if ($p>$limitP||$e>max(1,min(30,(int)($c['per_email_hour']??5)))||$n>$limitN) { $pdo->commit(); header('Retry-After: '.(3600-(time()%3600))); v3error(429,'rate_limit_exceeded'); }
    $now=gmdate('Y-m-d H:i:s');
    $insert=$pdo->prepare('INSERT INTO requests_v2 (id,created_at,nombre,email,telefono,ciudad,servicio,descripcion,privacy_version,consented_at,detalle_consented_at,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
    $insert->execute([$id,$now,$name,$email,$phone,$city===''?null:$city,$service===''?null:$service,$description===''?null:$description,$version,$now,$hasDetail?$now:null,$mode==='qa'?'qa_sintetica':'nueva']);
    $pdo->commit();
} catch (Throwable) {
    if (isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction()) $pdo->rollBack();
    error_log('SM intake v3 persistence error'); v3error(500,'persistence_unavailable');
}
v3reply(201,['ok'=>true,'id'=>$id,'message'=>'Solicitud registrada. No implica aceptación del caso.']);
