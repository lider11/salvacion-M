<?php
declare(strict_types=1);
require dirname(__DIR__).'/backend/crm-core.php';
function check(bool $v,string $label):void{if(!$v){fwrite(STDERR,'FAIL '.$label.PHP_EOL);exit(1);}echo 'PASS '.$label.PHP_EOL;}
$password='prueba-segura-ficticia-2026';$cfg=['username'=>'daniel','password_hash'=>crm_password_hash($password),'auth_version'=>str_repeat('a',32)];
check(crm_authorize_user($cfg,'daniel',$password)!==null,'credenciales validas');check(crm_authorize_user($cfg,'daniel','mal')===null,'clave falsa');check(crm_authorize_user($cfg,'otro',$password)===null,'usuario falso');check(crm_e('<script>alert(1)</script>')==='&lt;script&gt;alert(1)&lt;/script&gt;','escape');check(crm_uuid('3268d9db-620c-48a1-a7c7-b7fd510572e9'),'UUID');check(!crm_uuid("x' OR 1=1"),'SQLi');check(crm_status('preservar')&&!crm_status('qa_sintetica')&&crm_status('qa_sintetica',true),'estados y separacion QA');
$_SESSION=['csrf'=>str_repeat('a',64)];check(crm_token_valid(str_repeat('a',64))&&!crm_token_valid(''),'CSRF');$_SESSION=[];check(!crm_token_valid(''),'CSRF ausente');
$_SESSION=['crm_user'=>['username'=>'daniel','role'=>'admin'],'crm_auth_version'=>str_repeat('a',32),'crm_last'=>time()-1801,'crm_start'=>time()-1801];check(crm_current_user($cfg)===null,'inactividad');
$_SESSION=['crm_user'=>['username'=>'daniel','role'=>'admin'],'crm_auth_version'=>str_repeat('b',32),'crm_last'=>time(),'crm_start'=>time()];check(crm_current_user($cfg)===null,'revocar sesion anterior');
check(str_contains(crm_scope(true),'example.invalid')&&str_contains(crm_scope(false),"status <> 'qa_sintetica'"),'alcance QA');echo "CRM_SMOKE_PASS\n";
