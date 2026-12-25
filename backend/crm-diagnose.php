<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=realpath(getcwd());$repo=realpath(dirname(__DIR__));
if(!$root||!$repo||!str_starts_with($repo,$root.'/private/'))exit("STOP: ejecutar desde dominio\n");
$files=['backend/crm-core.php'=>'backend/crm-core.php','crm/index.php'=>'public_html/crm/index.php','crm/style.css'=>'public_html/crm/style.css','crm/.htaccess'=>'public_html/crm/.htaccess'];
foreach($files as $src=>$dest){
 $f=$root.'/'.$dest;echo $dest.': '.(!is_file($f)?'FALTA':(hash_file('sha256',$f)===hash_file('sha256',$repo.'/'.$src)?'COINCIDE':'DIFIERE')).PHP_EOL;
}
try{
 $core=$root.'/backend/crm-core.php';
 if(!is_file($core)||hash_file('sha256',$core)!==hash_file('sha256',$repo.'/backend/crm-core.php'))throw new RuntimeException('core distinto; revisar instalacion');
 require $core;
 $c=crm_config();echo 'MODO '.$c['mode'].PHP_EOL;
 $p=crm_db($c);echo "MYSQL_OK\n";
 foreach(['requests_v2','crm_login_limits_v3','crm_audit_v3'] as $t){$p->query('SELECT COUNT(*) FROM '.$t);echo $t." OK\n";}
 if($c['mode']!=='qa')exit("MODO PRODUCCION: sin pruebas de escritura\n");
 $allowed=crm_attempt($p,'qa_probe',$c['throttle_key'],'192.0.2.1');echo 'LIMITES '.($allowed?'OK':'CUOTA').PHP_EOL;
 $p->beginTransaction();try{crm_audit($p,'qa_probe','qa_diagnostic');echo "AUDITORIA_OK\n";}finally{$p->rollBack();}
 echo "DIAGNOSTICO_OK\n";
}catch(PDOException $e){echo 'SQLSTATE '.$e->getCode().' DRIVER '.($e->errorInfo[1]??'?').PHP_EOL;exit(1);}
catch(Throwable $e){echo 'CRM_FAIL '.($e instanceof RuntimeException?$e->getMessage():get_class($e)).PHP_EOL;exit(1);}
