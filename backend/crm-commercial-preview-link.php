<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=realpath(dirname(__DIR__,3));$private=$root?realpath($root.'/private'):false;$crm=$root?realpath($root.'/public_html/crm'):false;
if(!$private||!$crm||!str_starts_with(__DIR__,$private.DIRECTORY_SEPARATOR)){fwrite(STDERR,"STOP: checkout privado requerido\n");exit(1);}
$p=$crm.'/index.php';
$old='<h1>Salvación M <small>CRM privado</small></h1><?php if($user):?>';
$new='<h1>Salvación M <small>CRM privado</small></h1><?php if($user&&is_file(__DIR__.\'/comercial-qa.php\')):?><nav><a href="/crm/comercial-qa.php">Ver gestión comercial (QA)</a></nav><?php endif;?><?php if($user):?>';
$tmp=null;
try{
 if(is_link($p)||!is_file($p)||!is_file($crm.'/comercial-qa.php'))throw new RuntimeException('rutas no disponibles');
 $current=file_get_contents($p);
 if($current===false||!str_contains($current,'crm_pk_session_valid()')||!str_contains($current,'Entrar con Windows Hello'))throw new RuntimeException('acceso original no identificado');
 if(substr_count($current,$new)===1&&substr_count($current,$old)===0){echo "QA_ENLACE_YA_LISTO\n";exit;}
 if(substr_count($current,$old)!==1||substr_count($current,$new)!==0)throw new RuntimeException('encabezado distinto');
 $next=str_replace($old,$new,$current);
 $backup=$private.'/respaldo-crm-qa-link-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
 if(!mkdir($backup,0700)||file_put_contents($backup.'/index.php',$current)!==strlen($current)||!chmod($backup.'/index.php',0600))throw new RuntimeException('respaldo');
 $tmp=tempnam($backup,'.qa-link-');
 if(!$tmp||!chmod($tmp,0600)||file_put_contents($tmp,$next)!==strlen($next)||file_get_contents($tmp)!==$next||file_get_contents($p)!==$current)throw new RuntimeException('temporal');
 $output=[];$result=1;exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp),$output,$result);
 if($result!==0||!chmod($tmp,fileperms($p)&0777)||!rename($tmp,$p))throw new RuntimeException('lint o escritura');
 $tmp=null;echo "QA_ENLACE_LISTO\n";
}catch(Throwable $e){if(is_string($tmp)&&is_file($tmp))@unlink($tmp);fwrite(STDERR,"STOP: ".($e instanceof RuntimeException?$e->getMessage():'error').PHP_EOL);exit(1);}
