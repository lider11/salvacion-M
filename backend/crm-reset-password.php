<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/crm-core.php';
$root=realpath(dirname(__DIR__,3));$private=$root?realpath($root.'/private'):false;
if(!$root||!$private||!str_starts_with(realpath(__DIR__),$private.DIRECTORY_SEPARATOR))exit("STOP: checkout privado requerido\n");
$path=$private.'/crm-config.php';$tmp=null;
try{
 if(!is_file($path)||is_link($path))throw new RuntimeException('configuracion privada no disponible');
 $c=require $path;
 if(!is_array($c)||($c['mode']??'')!=='production'||($c['enabled']??false)!==true||($c['username']??'')!=='daniel')throw new RuntimeException('configuracion no corresponde al CRM activo');
 $password=getenv('SM_CRM_PASSWORD');if(!is_string($password))throw new RuntimeException('clave no suministrada');
 $hash=crm_password_hash($password);if(!password_verify($password,$hash))throw new RuntimeException('verificacion clave');
 $backup=tempnam($private,'crm-config-pre-reset-');if($backup===false||!chmod($backup,0600)||!copy($path,$backup))throw new RuntimeException('respaldo privado');
 $c['password_hash']=$hash;$c['auth_version']=bin2hex(random_bytes(16));$c['throttle_key']=bin2hex(random_bytes(32));
 $data="<?php\ndeclare(strict_types=1);\nreturn ".var_export($c,true).";\n";
 $tmp=tempnam($private,'.crm-reset-');if($tmp===false||!chmod($tmp,0600)||file_put_contents($tmp,$data)!==strlen($data)||!rename($tmp,$path))throw new RuntimeException('escritura privada');
 $tmp=null;$after=require $path;if(!password_verify($password,$after['password_hash']))throw new RuntimeException('validacion posterior');
 echo "CRM_CLAVE_ACTUALIZADA; sesiones anteriores revocadas\n";
}catch(Throwable $e){if(is_string($tmp)&&is_file($tmp))@unlink($tmp);fwrite(STDERR,"STOP: ".($e instanceof RuntimeException?$e->getMessage():'clave invalida o error de configuracion').PHP_EOL);exit(1);}
