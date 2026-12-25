<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=realpath(dirname(__DIR__,3));
if(!$root||!str_starts_with(realpath(__DIR__),$root.'/private/'))exit("STOP: checkout privado requerido\n");
require $root.'/backend/crm-core.php';require $root.'/backend/crm-passkey.php';
try{
 $cfg=crm_config();if(($cfg['mode']??'')!=='production'||($cfg['username']??'')!=='daniel')throw new RuntimeException('CRM no activo');
 $lib=crm_pk_lib();
 $replace=($argv[1]??'')==='--replace';
 $token=crm_pk_enroll_token($replace);
 echo "CRM_PASSKEY_LISTA\nAbre en tu navegador personal este enlace (10 minutos, un solo uso). No lo compartas ni envies captura.\n";
 echo "https://salvacionm.site/crm/index.php#enroll=".$token.PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'STOP: '.($e instanceof RuntimeException?$e->getMessage():'configuracion de acceso').PHP_EOL);exit(1);}
