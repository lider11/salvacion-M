<?php
declare(strict_types=1);
// Despliegue selectivo desde un checkout privado de GitHub. No modificar .htaccess ni H03.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$mode=$argv[1]??'--check'; $site=realpath($argv[2]??'');
if(!in_array($mode,['--check','--activate'],true)||$site===false){exit("USO: php backend/deploy-v2.php --check /ruta/dominio\n");}
$repo=realpath(dirname(__DIR__));$private=realpath($site.'/private');$public=realpath($site.'/public_html');
if(!$repo||!$private||!$public||!str_starts_with($repo,$private.DIRECTORY_SEPARATOR)||str_starts_with($repo,$public.DIRECTORY_SEPARATOR)){exit("STOP: checkout debe estar en private\n");}
if($mode==='--activate'&&($argv[3]??'')!=='--cron-confirmado'){exit("STOP: confirmar tarea cron horaria en hPanel antes de activar\n");}
function atom(string $file,string $data,int $mode):void{
 $tmp=tempnam(dirname($file),'.smv2-');if($tmp===false)throw new RuntimeException('archivo temporal');
 if(!chmod($tmp,$mode)||file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$file)){@unlink($tmp);throw new RuntimeException('escritura');}
}
function configText(array $c):string{return "<?php\ndeclare(strict_types=1);\nreturn ".var_export($c,true).";\n";}
try{
 $prod=require $private.'/intake-v2-prod.php';$qa=require $private.'/intake-v2.php';
 if(!is_array($prod)||!is_array($qa)||($prod['mode']??'')!=='disabled'||($prod['approved']??true)!==false||!in_array($qa['mode']??'',['qa','disabled'],true)||!str_starts_with($prod['dsn'],'mysql:')||$prod['dsn']===$qa['dsn']||$prod['db_user']===$qa['db_user']||$prod['rate_key']===$qa['rate_key']||($prod['privacy_version']??'')!=='sm-intake-v2-1.0')throw new RuntimeException('configuraciones deben estar separadas y produccion cerrada');
 $db=new PDO($prod['dsn'],$prod['db_user'],$prod['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 foreach(['requests_v2','request_limits_v2'] as $t)if((int)$db->query('SELECT COUNT(*) FROM '.$t)->fetchColumn()!==0)throw new RuntimeException('produccion no vacia; no repetir instalacion');
 if(hash_file('sha256',$repo.'/api/requests-v2.php')!==hash_file('sha256',$public.'/api/requests-v2.php'))throw new RuntimeException('API no coincide con la QA acreditada');
 if(hash_file('sha256',$repo.'/js/formulario-v2.js')!==hash_file('sha256',$public.'/js/formulario-v2.js'))throw new RuntimeException('JS V2 no coincide con QA');
 $paths=['index.html','privacidad.html','js/main.js','js/formulario-v2.js','js/social.js','css/style.css','css/glass.css','api/requests-v2.php'];
 // Copiar recursos públicos de imagen del repositorio, no documentación, migraciones ni .git.
 foreach(glob($repo.'/assets/*')?:[] as $asset)if(is_file($asset)&&preg_match('/\.(png|jpg|jpeg|svg|webp|woff2)$/i',$asset))$paths[]='assets/'.basename($asset);
 $bundle=[];foreach($paths as $f){$s=file_get_contents($repo.'/'.$f);if($s===false)throw new RuntimeException('archivo faltante');$bundle[$public.'/'.$f]=$s;}
 $date=(new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('d/m/Y');
 $policy=str_replace('25/12/2026 (sujeta a habilitación efectiva del formulario)',$date,$bundle[$public.'/privacidad.html']);
 $bundle[$public.'/privacidad.html']=$policy;$bundle[$public.'/privacidad-v2.html']=$policy;
 $bundle[$private.'/retencion-v2.php']=file_get_contents($repo.'/backend/retencion-v2.php');
 echo "PRECHECK_OK: codigo cotejado; bases separadas; produccion vacia.\n";
 echo 'Tarea cron necesaria: '.PHP_BINARY.' '.$private.'/retencion-v2.php --apply (0 * * * *)'.PHP_EOL;
 if($mode==='--check')exit;
 $backup=$private.'/respaldo-github-v2-'.gmdate('Ymd-His');if(!mkdir($backup,0700))throw new RuntimeException('respaldo');
 $old=[]; $written=[];
 foreach(array_keys($bundle) as $path){
  if(is_file($path)){ $id=hash('sha256',$path);if(!copy($path,$backup.'/'.$id))throw new RuntimeException('respaldo archivo');chmod($backup.'/'.$id,0600);$old[$path]=$backup.'/'.$id; }
  else $old[$path]=null;
 }
 foreach(['intake-v2.php','intake-v2-prod.php'] as $name){if(!copy($private.'/'.$name,$backup.'/'.$name))throw new RuntimeException('respaldo config');chmod($backup.'/'.$name,0600);}
 file_put_contents($backup.'/mapa.json',json_encode($old,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));chmod($backup.'/mapa.json',0600);
 try{
  $off=$qa;$off['mode']='disabled';$off['approved']=false;atom($private.'/intake-v2.php',configText($off),0600);
  foreach($bundle as $path=>$content){if(!is_dir(dirname($path))&&!mkdir(dirname($path),0755,true))throw new RuntimeException('carpeta');atom($path,$content,str_starts_with($path,$private.'/')?0600:0644);$written[]=$path;}
  $prod['environment']='production';$prod['mode']='production';$prod['approved']=true;$prod['retention_enabled']=true;
  atom($private.'/intake-v2-prod.php',configText($prod),0600);
  // API recibe datos reales únicamente después de copiar todos los archivos y confirmar la tarea.
  atom($private.'/intake-v2.php',configText($prod),0600);
 }catch(Throwable $e){
  foreach($written as $path){if($old[$path]!==null)atom($path,file_get_contents($old[$path]),str_starts_with($path,$private.'/')?0600:0644);else @unlink($path);}
  atom($private.'/intake-v2-prod.php',file_get_contents($backup.'/intake-v2-prod.php'),0600);
  atom($private.'/intake-v2.php',file_get_contents($backup.'/intake-v2.php'),0600);
  throw new RuntimeException('restauracion ejecutada');
 }
 echo "PRODUCCION_ACTIVADA DESDE GITHUB\n";
 echo 'Respaldo privado: '.basename($backup).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'STOP: '.($e instanceof PDOException?'conexion MySQL':($e instanceof RuntimeException?$e->getMessage():'error de despliegue')).PHP_EOL);exit(1);}
