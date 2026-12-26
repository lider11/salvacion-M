<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/crm-core.php';
$mode=$argv[1]??'';$root=realpath($argv[2]??'');$repo=realpath(dirname(__DIR__));if(!$root||!$repo||!in_array($mode,['--qa','--resume-qa','--upgrade-qa','--activate'],true)){exit("USO: --qa, --resume-qa o --upgrade-qa /dominio /config_qa; --activate /dominio --approve-crm\n");}
$private=realpath($root.'/private');$public=realpath($root.'/public_html');if(!$private||!$public||!str_starts_with($repo,$private.DIRECTORY_SEPARATOR)){exit("STOP: checkout privado requerido\n");}
function ci_write(string $p,string $s,int $mode):void{$tmp=tempnam(dirname($p),'.crm-');if($tmp===false)throw new RuntimeException('temporal');if(!chmod($tmp,$mode)||file_put_contents($tmp,$s)!==strlen($s)||!rename($tmp,$p)){@unlink($tmp);throw new RuntimeException('escritura');}}
function ci_config(array $c):string{return "<?php\ndeclare(strict_types=1);\nreturn ".var_export($c,true).";\n";}
function ci_db(array $c):PDO{return new PDO($c['dsn'],$c['db_user'],$c['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);}
function ci_migrate(PDO $db,string $sql):void{foreach(explode(';',preg_replace('/^\s*--.*$/m','',$sql)) as $s)if(trim($s)!=='')$db->exec($s);}
function ci_check(bool $v,string $name):void{if(!$v)throw new RuntimeException('QA: '.$name);echo 'PASS '.$name.PHP_EOL;}
function ci_http(string $url,string $jar,?array $form=null):array{
 $h=curl_init($url);if($h===false)throw new RuntimeException('curl');$opts=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_COOKIEJAR=>$jar,CURLOPT_COOKIEFILE=>$jar,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>['Cache-Control: no-cache']];if($form!==null){$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]=http_build_query($form,'','&',PHP_QUERY_RFC3986);$opts[CURLOPT_HTTPHEADER]=['Origin: https://salvacionm.site','Content-Type: application/x-www-form-urlencoded','Cache-Control: no-cache'];}curl_setopt_array($h,$opts);$html=curl_exec($h);$status=(int)curl_getinfo($h,CURLINFO_HTTP_CODE);curl_close($h);if(!is_string($html))throw new RuntimeException('HTTP no confirmado');echo 'HTTP '.$status.PHP_EOL;return [$status,$html];
}
function ci_token(string $html):string{if(!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$html,$m))throw new RuntimeException('CSRF ausente');return $m[1];}
$jar=null;$qaConfigPath=$private.'/crm-qa-db.php';$configPath=$private.'/crm-config.php';$proof=$private.'/crm-qa-result.json';
try{
 $prod=require $private.'/intake-v3.php';if(!is_array($prod)||($prod['mode']??'')!=='production'||($prod['approved']??false)!==true)throw new RuntimeException('formulario V3 no activo');
 $sql=file_get_contents($repo.'/backend/migrations/crm_v3_mysql.sql');$bundle=['backend/crm-core.php'=>$root.'/backend/crm-core.php','crm/index.php'=>$public.'/crm/index.php','crm/style.css'=>$public.'/crm/style.css','crm/.htaccess'=>$public.'/crm/.htaccess'];
 $hash=hash_init('sha256');hash_update($hash,$sql);foreach($bundle as $src=>$dest)hash_update_file($hash,$repo.'/'.$src);$digest=hash_final($hash);
 if(in_array($mode,['--qa','--resume-qa','--upgrade-qa'],true)){
  $resume=$mode==='--resume-qa';$upgrade=$mode==='--upgrade-qa';
  if(is_file($proof))throw new RuntimeException('QA ya registrada; no repetir');
  if(!$resume&&!$upgrade&&(is_file($configPath)||is_file($public.'/crm/index.php')))throw new RuntimeException('CRM ya instalado; utilizar --resume-qa');
  foreach($bundle as $src=>$dest)if(is_link($dest)||(!$upgrade&&is_file($dest)&&(!$resume||hash_file('sha256',$repo.'/'.$src)!==hash_file('sha256',$dest))))throw new RuntimeException('archivo existente distinto: '.$src.'; no sobrescribir');
  foreach([$configPath,$qaConfigPath] as $path)if(is_link($path))throw new RuntimeException('configuracion privada no regular');
  if(!function_exists('curl_init'))throw new RuntimeException('extension curl no disponible');
  $source=realpath($argv[3]??'');if(!$source||!str_starts_with($source,$private.DIRECTORY_SEPARATOR))throw new RuntimeException('config QA privada');$qa=require $source;
  if(!is_array($qa)||!in_array($qa['mode']??'',['qa','disabled'],true)||$qa['dsn']===$prod['dsn']||$qa['db_user']===$prod['db_user'])throw new RuntimeException('bases no separadas');
  $password=getenv('SM_CRM_PASSWORD');if(!is_string($password)||mb_strlen($password,'UTF-8')<16||strlen($password)>64)throw new RuntimeException('clave local de 16 a 64 caracteres ASCII o maximo 64 bytes');
  $cfg=['enabled'=>true,'mode'=>'qa','username'=>'daniel','password_hash'=>crm_password_hash($password),'throttle_key'=>bin2hex(random_bytes(32)),'auth_version'=>bin2hex(random_bytes(16))];
  if(!$upgrade&&is_file($configPath)){
    $cfg=require $configPath;
    if(!is_array($cfg)||($cfg['mode']??'')!=='qa'||($cfg['enabled']??false)!==true||($cfg['username']??'')!=='daniel')throw new RuntimeException('configuracion no es QA; no modificar');
    if(crm_authorize_user($cfg,'daniel',$password)===null)throw new RuntimeException('clave existente no coincide; utilizar clave inicial');
  }
  if(!$upgrade&&is_file($qaConfigPath)){
    $prior=require $qaConfigPath;
    if(!is_array($prior)||($prior['mode']??'')!=='qa'||($prior['dsn']??null)!==$qa['dsn']||($prior['db_user']??null)!==$qa['db_user'])throw new RuntimeException('configuracion QA existente distinta; no modificar');
    $qa=$prior;
  }
  ci_check(crm_authorize_user($cfg,'daniel',$password)!==null&&crm_authorize_user($cfg,'daniel','not-the-password')===null,'hash');
  $p=ci_db($qa);ci_migrate($p,$sql);$counts=crm_counts($p,true);ci_check(array_sum($counts)>0,'solicitud V3 sintetica');$r=crm_list($p,'',1,true)['rows'][0];$id=$r['id'];$old=$r['status'];ci_check(crm_uuid($id)&&crm_detail($p,$id,true)!==null,'detalle QA');
  if($upgrade){
    // Preserve the previous CRM outside public_html. No request table or production configuration is modified.
    $backup=$private.'/respaldo-crm-previo-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
    if(!mkdir($backup,0700))throw new RuntimeException('respaldo privado no creado');
    $moves=[$public.'/crm'=>$backup.'/crm-publico',$root.'/backend/crm-core.php'=>$backup.'/crm-core.php',$configPath=>$backup.'/crm-config.php',$qaConfigPath=>$backup.'/crm-qa-db.php',$private.'/crm-sessions'=>$backup.'/crm-sessions'];
    $done=[];
    try{
      foreach($moves as $from=>$to){
        if(is_link($from))throw new RuntimeException('ruta CRM simbolica; no sustituir');
        if(!file_exists($from))continue;
        if(!rename($from,$to))throw new RuntimeException('no se pudo respaldar componente CRM');
        $done[$from]=$to;
      }
    }catch(Throwable $err){
      foreach(array_reverse($done,true) as $from=>$to){if(!rename($to,$from))throw new RuntimeException('respaldo parcial; conservar '.basename($backup));}
      throw $err;
    }
    echo 'RESPALDO_CRM_OK '.basename($backup).PHP_EOL;
  }
  if(!is_dir($private.'/crm-sessions')&&!mkdir($private.'/crm-sessions',0700))throw new RuntimeException('sesiones');chmod($private.'/crm-sessions',0700);
  foreach($bundle as $src=>$dest){if(is_file($dest))continue;if(!is_dir(dirname($dest))&&!mkdir(dirname($dest),0755,true))throw new RuntimeException('carpeta');ci_write($dest,file_get_contents($repo.'/'.$src),str_starts_with($dest,$public.'/')?0644:0600);}
  $qa['mode']='qa';if(!is_file($qaConfigPath))ci_write($qaConfigPath,ci_config($qa),0600);if(!is_file($configPath))ci_write($configPath,ci_config($cfg),0600);
  $url='https://salvacionm.site/crm/index.php';$jar=tempnam($private,'crm-cookie-');if($jar===false)throw new RuntimeException('cookie');chmod($jar,0600);
  [$h,$html]=ci_http($url,$jar);ci_check($h===200&&str_contains($html,'Acceso administrativo')&&!str_contains($html,'Solicitudes recibidas'),'anonimo sin datos');
  [$h,$x]=ci_http($url,$jar,['action'=>'status','id'=>$id,'status'=>'contactada']);ci_check($h===403,'CSRF');$csrf=ci_token($html);
  [$h,$x]=ci_http($url,$jar,['action'=>'login','csrf'=>$csrf,'username'=>'daniel','password'=>'wrong-fictitious']);ci_check($h===401,'clave incorrecta');
  [$h,$x]=ci_http($url,$jar,['action'=>'login','csrf'=>$csrf,'username'=>'daniel','password'=>$password]);ci_check($h===303,'login');
  [$h,$x]=ci_http($url,$jar);ci_check($h===200&&str_contains($x,'Solicitudes recibidas')&&str_contains($x,'Modo QA'),'lista');
  [$h,$x]=ci_http($url.'?id='.$id,$jar);ci_check($h===200&&str_contains($x,'Prueba Sintetica'),'detalle');$csrf=ci_token($x);
  // Probar un cambio real y devolver la fila sintética a su estado inicial, incluso si falla HTTP.
  $next=$old==='contactada'?'qa_sintetica':'contactada';
  try{
    [$h,$x]=ci_http($url,$jar,['action'=>'status','csrf'=>$csrf,'id'=>$id,'status'=>$next]);ci_check($h===303&&crm_detail($p,$id,true)['status']===$next,'actualizacion');
    [$h,$x]=ci_http($url,$jar,['action'=>'status','csrf'=>$csrf,'id'=>$id,'status'=>$old]);ci_check($h===303&&crm_detail($p,$id,true)['status']===$old,'restauracion QA');
  }finally{
    $row=crm_detail($p,$id,true);
    if($row&&$row['status']!==$old){if(!crm_update_status($p,$id,$old,['username'=>'daniel','role'=>'admin'],true))throw new RuntimeException('restauracion QA pendiente');}
  }
  [$h,$x]=ci_http($url,$jar,['action'=>'logout','csrf'=>$csrf]);ci_check($h===303,'logout');[$h,$x]=ci_http($url,$jar);ci_check($h===200&&!str_contains($x,'Solicitudes recibidas'),'sesion cerrada');
  @unlink($jar);$jar=null;$e=['ok'=>true,'sha256'=>$digest,'checks'=>['anonimo','csrf','clave incorrecta','login','listado','detalle','actualizacion','restauracion QA','logout'],'utc'=>gmdate('c')];ci_write($proof,json_encode($e,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),0600);echo "CRM_QA_APROBADA\n".json_encode($e).PHP_EOL;exit;
 }
 if(($argv[3]??'')!=='--approve-crm')throw new RuntimeException('autorizacion requerida');$e=json_decode(file_get_contents($proof),true);if(!is_array($e)||($e['ok']??false)!==true||!hash_equals($digest,$e['sha256']??''))throw new RuntimeException('QA no acreditada');
 $cfg=require $configPath;if(($cfg['mode']??'')!=='qa'||($cfg['enabled']??false)!==true)throw new RuntimeException('CRM QA no activo');foreach($bundle as $src=>$dest)if(hash_file('sha256',$repo.'/'.$src)!==hash_file('sha256',$dest))throw new RuntimeException('archivo CRM instalado difiere');
 $p=ci_db($prod);ci_migrate($p,$sql);$total=(int)$p->query('SELECT COUNT(*) FROM requests_v2')->fetchColumn();
 $backup=$private.'/crm-config-qa-backup.php';if(is_file($backup)||!copy($configPath,$backup))throw new RuntimeException('respaldo config');chmod($backup,0600);
 // Conservar retencion del formulario y agregar auditoria y limites tecnicos al mismo cron.
 $ret=$repo.'/backend/retencion-v2.php';$retBackup=$private.'/retencion-v2-pre-crm.php';if(is_file($retBackup)||!copy($private.'/retencion-v2.php',$retBackup))throw new RuntimeException('respaldo retencion');chmod($retBackup,0600);
 ci_write($private.'/retencion-v2.php',file_get_contents($ret),0600);
 $cfg['mode']='production';$cfg['auth_version']=bin2hex(random_bytes(16));$cfg['throttle_key']=bin2hex(random_bytes(32));ci_write($configPath,ci_config($cfg),0600);
 echo 'CRM_PRODUCCION_ACTIVA; solicitudes existentes='.$total.PHP_EOL;
}catch(Throwable $e){if($jar!==null&&is_file($jar))@unlink($jar);fwrite(STDERR,'STOP: '.($e instanceof PDOException?'conexion o SQL':($e instanceof RuntimeException?$e->getMessage():'error de CRM')).PHP_EOL);exit(1);}
