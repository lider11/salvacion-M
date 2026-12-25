<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=realpath(dirname(__DIR__,3));$private=$root?realpath($root.'/private'):false;$crm=$root?realpath($root.'/public_html/crm'):false;
if(!$private||!$crm||!str_starts_with(__DIR__,$private.DIRECTORY_SEPARATOR)){fwrite(STDERR,"STOP: checkout privado requerido\n");exit(1);}
$p=$crm.'/.htaccess';$old='^(?!index\.php$).+\.php$';$new='^(?!(?:index|comercial-qa)\.php$).+\.php$';$tmp=null;
try{
 if(is_link($p)||!is_file($p)||is_link($crm.'/comercial-qa.php')||!is_file($crm.'/comercial-qa.php')||
    hash_file('sha256',$crm.'/comercial-qa.php')!==hash_file('sha256',dirname(__DIR__).'/crm/comercial.php')||
    hash_file('sha256',$root.'/backend/crm-commercial.php')!==hash_file('sha256',__DIR__.'/crm-commercial.php'))throw new RuntimeException('vista o backend no coinciden');
 $current=file_get_contents($p);
 if($current===false||!str_contains($current,'Require all denied'))throw new RuntimeException('proteccion previa no identificada');
 if(substr_count($current,$new)===1&&substr_count($current,$old)===0){echo "QA_ACCESO_YA_LISTO\n";exit;}
 if(substr_count($current,$old)!==1||substr_count($current,$new)!==0)throw new RuntimeException('regla previa distinta');
 $next=str_replace($old,$new,$current);
 $backup=$private.'/respaldo-crm-qa-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
 if(!mkdir($backup,0700)||file_put_contents($backup.'/.htaccess',$current)!==strlen($current)||!chmod($backup.'/.htaccess',0600))throw new RuntimeException('respaldo');
 $tmp=tempnam($crm,'.qa-access-');
 if(!$tmp||!chmod($tmp,0600)||file_put_contents($tmp,$next)!==strlen($next)||file_get_contents($tmp)!==$next||file_get_contents($p)!==$current||!chmod($tmp,fileperms($p)&0777)||!rename($tmp,$p))throw new RuntimeException('escritura');
 $tmp=null;echo "QA_ACCESO_LISTO\n";
}catch(Throwable $e){if(is_string($tmp)&&is_file($tmp))@unlink($tmp);fwrite(STDERR,"STOP: ".($e instanceof RuntimeException?$e->getMessage():'error').PHP_EOL);exit(1);}
