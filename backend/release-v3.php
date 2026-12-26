<?php
declare(strict_types=1);
// Ejecutar desde checkout privado. QA automática de la ampliación, no repite pruebas V2.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$mode=$argv[1]??''; $root=realpath($argv[2]??'');$repo=realpath(dirname(__DIR__));
if(!in_array($mode,['--qa','--activate'],true)||!$root||!$repo){exit("USO: --qa /ruta/dominio /ruta/config-QA; --activate /ruta/dominio --approve-1.1\n");}
$private=realpath($root.'/private');$public=realpath($root.'/public_html');
if(!$private||!$public||!str_starts_with($repo,$private.DIRECTORY_SEPARATOR)){exit("STOP: checkout debe estar en private\n");}
function writeSafe(string $p,string $s,int $mode):void{$tmp=tempnam(dirname($p),'.smv3-');if($tmp===false)throw new RuntimeException('archivo temporal');if(!chmod($tmp,$mode)||file_put_contents($tmp,$s)!==strlen($s)||!rename($tmp,$p)){@unlink($tmp);throw new RuntimeException('escritura');}}
function codeConfig(array $c):string{return "<?php\ndeclare(strict_types=1);\nreturn ".var_export($c,true).";\n";}
function db(array $c):PDO{return new PDO($c['dsn'],$c['db_user'],$c['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);}
function rows(PDO $p):int{return (int)$p->query('SELECT COUNT(*) FROM requests_v2')->fetchColumn();}
function migrate(PDO $p,string $sql):void{$clean=preg_replace('/^\s*--.*$/m','',$sql);foreach(explode(';',$clean) as $stmt){if(trim($stmt)!=='')$p->exec($stmt);}}
function request(string $url,array $payload,?string $key):array{
 $h=curl_init($url.'?qa='.bin2hex(random_bytes(6)));if($h===false)throw new RuntimeException('curl');
 $headers=['Origin: https://salvacionm.site','Sec-Fetch-Site: same-origin','Content-Type: application/json','Accept: application/json'];if($key!==null)$headers[]='X-SM-QA-Key: '.$key;
 curl_setopt_array($h,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>20]);$raw=curl_exec($h);$status=(int)curl_getinfo($h,CURLINFO_HTTP_CODE);curl_close($h);if(!is_string($raw))throw new RuntimeException('respuesta HTTP no confirmada; no repetir');$d=json_decode($raw,true);return [$status,is_array($d)?$d:[]];
}
try{
 $active=require $private.'/intake-v2.php';$prod=require $private.'/intake-v2-prod.php';
 if(($active['mode']??'')!=='production'||($active['approved']??false)!==true||$active['dsn']!==$prod['dsn'])throw new RuntimeException('V2 produccion no cotejada');
 $sql=file_get_contents($repo.'/backend/migrations/20261225_intake_v3.sql');$api=file_get_contents($repo.'/api/requests-v3.php');$js=file_get_contents($repo.'/js/formulario-v3.js');$index=file_get_contents($repo.'/index.html');$policy=file_get_contents($repo.'/privacidad.html');
 if(!is_string($sql)||!is_string($api)||!is_string($js)||!is_string($index)||!is_string($policy)||!str_contains($index,'data-intake-enabled="false"'))throw new RuntimeException('fuentes');
 $hash=hash('sha256',$sql.$api.$js.$index.$policy);$evidenceFile=$private.'/qa-v3-result.json';
 if($mode==='--qa'){
  if(is_file($evidenceFile)||is_file($private.'/qa-v3.started'))throw new RuntimeException('ya se inicio QA V3; revisar evidencia y conteos antes de repetir');
  if(!function_exists('curl_init'))throw new RuntimeException('extension curl no disponible');
  $source=realpath($argv[3]??'');if(!$source||!str_starts_with($source,$private.DIRECTORY_SEPARATOR))throw new RuntimeException('configuracion QA debe estar en private');
  $qa=require $source;if(!is_array($qa)||!in_array($qa['mode']??'',['qa','disabled'],true)||$qa['dsn']===$prod['dsn']||$qa['db_user']===$prod['db_user'])throw new RuntimeException('QA no separada');
  $pdo=db($qa);$before=rows($pdo);migrate($pdo,$sql);if(rows($pdo)!==$before)throw new RuntimeException('conteos QA');
  if(is_file($private.'/intake-v3.php')||is_file($public.'/api/requests-v3.php'))throw new RuntimeException('V3 ya instalado; revisar');
  $key=bin2hex(random_bytes(32));$qa['privacy_version']='sm-intake-v3-1.1';$qa['mode']='qa';$qa['approved']=false;$qa['rate_key']=bin2hex(random_bytes(32));$qa['qa_key_sha256']=hash('sha256',$key);$qa['per_email_hour']=5;
  writeSafe($private.'/intake-v3.php',codeConfig($qa),0600);writeSafe($public.'/api/requests-v3.php',$api,0644);
  $body=['nombre'=>'Prueba Sintetica','email'=>'qa-'.bin2hex(random_bytes(4)).'@example.invalid','telefono'=>'+12025550123','ciudad'=>'Ciudad Prueba','servicio'=>'citas','descripcion'=>'Consulta administrativa ficticia.','consentimiento'=>true,'detalle_consentimiento'=>true,'privacy_version'=>'sm-intake-v3-1.1'];
  $url='https://salvacionm.site/api/requests-v3.php';
  $tests=[];foreach([[null,$body,403,'intake_disabled'],[$key,array_replace($body,['consentimiento'=>false]),422,'validation_failed'],[$key,array_replace($body,['detalle_consentimiento'=>false]),422,'validation_failed'],[$key,array_merge($body,['adjunto'=>'ficticio']),400,'invalid_payload']] as [$k,$p,$expected,$error]){[$http,$r]=request($url,$p,$k);if($http!==$expected||($r['error']??'')!==$error)throw new RuntimeException('prueba negativa QA no coincide: '.$http);$tests[]=$http;}
  if(rows($pdo)!==$before)throw new RuntimeException('pruebas negativas cambiaron conteo');
  writeSafe($private.'/qa-v3.started',gmdate('c'),0600);
  [$http,$r]=request($url,$body,$key);if($http!==201||($r['ok']??false)!==true||!is_string($r['id']??null))throw new RuntimeException('POST sintetico no confirmado; consultar DB antes de repetir');
  $q=$pdo->prepare('SELECT email,ciudad,servicio,descripcion,detalle_consented_at,privacy_version,status FROM requests_v2 WHERE id=?');$q->execute([$r['id']]);$row=$q->fetch(PDO::FETCH_ASSOC);
  if(!$row||$row['email']!==$body['email']||$row['ciudad']!==$body['ciudad']||$row['servicio']!==$body['servicio']||$row['descripcion']!==$body['descripcion']||!$row['detalle_consented_at']||$row['privacy_version']!=='sm-intake-v3-1.1'||$row['status']!=='qa_sintetica'||rows($pdo)!==$before+1)throw new RuntimeException('fila no cotejada; no repetir');
  $qa['mode']='disabled';$qa['qa_key_sha256']='';writeSafe($private.'/intake-v3.php',codeConfig($qa),0600);
  $report=['ok'=>true,'source_sha256'=>$hash,'resultados'=>array_merge($tests,[201]),'uuid'=>$r['id'],'filas_qa_antes'=>$before,'filas_qa_despues'=>$before+1,'utc'=>gmdate('c')];writeSafe($evidenceFile,json_encode($report,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT),0600);echo "QA_V3_APROBADA\n".json_encode($report,JSON_UNESCAPED_UNICODE).PHP_EOL;exit;
 }
 if(($argv[3]??'')!=='--approve-1.1')throw new RuntimeException('falta aprobacion expresa de politica 1.1');
 $evidence=json_decode(file_get_contents($evidenceFile),true);if(!$evidence||($evidence['ok']??false)!==true||!hash_equals($hash,$evidence['source_sha256']??''))throw new RuntimeException('QA V3 no acreditada para estos archivos');
 if(($prod['retention_enabled']??false)!==true)throw new RuntimeException('retencion no habilitada');
 if(hash_file('sha256',$public.'/api/requests-v3.php')!==hash('sha256',$api))throw new RuntimeException('API instalada no coincide');
 $c=require $private.'/intake-v3.php';if(($c['mode']??'')!=='disabled')throw new RuntimeException('V3 debe estar cerrada');
 $p=db($prod);$before=rows($p);migrate($p,$sql);$after=rows($p);if($after<$before)throw new RuntimeException('conteo cambio durante migracion; revisar sin eliminar datos');
 $files=[$public.'/index.html'=>str_replace('data-intake-enabled="false"','data-intake-enabled="true"',$index),$public.'/privacidad.html'=>str_replace(['Versión 1.1 propuesta | pendiente de aprobación y vigencia','Versión ampliada para revisión. Solo será aplicable cuando el responsable la apruebe y habilite expresamente el formulario actualizado. La versión vigente anterior continúa aplicándose a las solicitudes ya recibidas.','Fecha de entrada en vigor: pendiente de aprobación y activación expresa.','La versión propuesta de esta política'],['Versión 1.1 | vigente desde '.(new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('d/m/Y'),'Las solicitudes anteriores conservan la autorización de la versión 1.0.','Fecha de entrada en vigor: '.(new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('d/m/Y').'.','La versión de esta política'],$policy),$public.'/js/main.js'=>file_get_contents($repo.'/js/main.js'),$public.'/js/formulario-v3.js'=>$js];
 $backup=$private.'/respaldo-v3-'.gmdate('Ymd-His');if(!mkdir($backup,0700))throw new RuntimeException('respaldo');$old=[];$written=[];
 foreach(array_keys($files) as $f){if(is_file($f)){if(!copy($f,$backup.'/'.basename($f)))throw new RuntimeException('respaldo archivo');chmod($backup.'/'.basename($f),0600);$old[$f]=$backup.'/'.basename($f);}else $old[$f]=null;}
 foreach(['intake-v2.php','intake-v3.php'] as $f){if(!copy($private.'/'.$f,$backup.'/'.$f))throw new RuntimeException('respaldo config');chmod($backup.'/'.$f,0600);}
 try{
  // Mantener V2 activo hasta copiar la interfaz; V3 solo acepta 1.1 tras configurar.
  foreach($files as $f=>$contents){writeSafe($f,$contents,0644);$written[]=$f;}
  $new=$prod;$new['privacy_version']='sm-intake-v3-1.1';$new['mode']='production';$new['approved']=true;$new['qa_key_sha256']='';$new['per_email_hour']=5;writeSafe($private.'/intake-v3.php',codeConfig($new),0600);
  $off=$active;$off['mode']='disabled';$off['approved']=false;writeSafe($private.'/intake-v2.php',codeConfig($off),0600);
 }catch(Throwable $x){foreach($written as $f){if($old[$f]!==null)writeSafe($f,file_get_contents($old[$f]),0644);else @unlink($f);}foreach(['intake-v2.php','intake-v3.php'] as $f)writeSafe($private.'/'.$f,file_get_contents($backup.'/'.$f),0600);throw new RuntimeException('activacion revertida; columnas aditivas se conservan');}
 echo 'V3_PRODUCCION_ACTIVADA; registros anteriores preservados; filas tras migracion='.$after.PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'STOP: '.($e instanceof PDOException?'conexion o SQL':($e instanceof RuntimeException?$e->getMessage():'error de release')).PHP_EOL);exit(1);}
