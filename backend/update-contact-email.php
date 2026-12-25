<?php
declare(strict_types=1);
// CLI only. Replace the published contact address without replacing the active V3 HTML/policy.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=realpath(dirname(__DIR__,3));$private=$root?realpath($root.'/private'):false;$pub=$root?realpath($root.'/public_html'):false;
if(!$root||!$private||!$pub||!str_starts_with(realpath(__DIR__),$private.DIRECTORY_SEPARATOR))exit("STOP: checkout privado requerido\n");
$old='info@salvacionm.com';$new='info@salvacionm.site';
function putContact(string $p,string $s):void{
 $t=tempnam(dirname($p),'.contact-');if(!$t)throw new RuntimeException('temporal');
 if(!chmod($t,0644)||file_put_contents($t,$s)!==strlen($s)||!rename($t,$p)){@unlink($t);throw new RuntimeException('escritura');}
}
$before=[];$changed=[];$written=[];
try{
 foreach(['index.html','privacidad.html'] as $name){
  $p=$pub.'/'.$name;if(is_link($p)||!is_file($p))throw new RuntimeException('archivo no disponible: '.$name);
  $s=file_get_contents($p);if($s===false)throw new RuntimeException('lectura '.$name);
  if($name==='index.html'&&(!str_contains($s,'data-intake-enabled="true"')||!str_contains($s,'formulario-v3.js')))throw new RuntimeException('formulario V3 no identificado');
  if($name==='privacidad.html'&&(!str_contains($s,'Versión 1.1 | vigente desde')||str_contains($s,'pendiente de aprobación y vigencia')))throw new RuntimeException('politica aprobada no identificada');
  $a=substr_count($s,$old);$b=substr_count($s,$new);
  if($a===0&&$b===2)continue;
  if($a!==2||$b!==0)throw new RuntimeException('correo distinto al esperado: '.$name);
  $before[$p]=$s;$changed[$p]=str_replace($old,$new,$s);
 }
 if(!$changed){echo "CORREO_INSTITUCIONAL_YA_ACTUALIZADO\n";exit;}
 $backup=$private.'/respaldo-correo-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
 if(!mkdir($backup,0700))throw new RuntimeException('respaldo');
 foreach($before as $p=>$s){$b=$backup.'/'.basename($p);if(file_put_contents($b,$s)!==strlen($s)||!chmod($b,0600))throw new RuntimeException('respaldo');}
 try{
  foreach($changed as $p=>$s){putContact($p,$s);$written[]=$p;}
  foreach($changed as $p=>$s)if(file_get_contents($p)!==$s)throw new RuntimeException('verificacion');
 }catch(Throwable $e){foreach(array_reverse($written) as $p)putContact($p,$before[$p]);throw $e;}
 echo "CORREO_INSTITUCIONAL_ACTUALIZADO\n";
}catch(Throwable $e){fwrite(STDERR,'STOP: '.($e instanceof RuntimeException?$e->getMessage():'error de actualizacion').PHP_EOL);exit(1);}
