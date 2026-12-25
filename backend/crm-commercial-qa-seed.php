<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/crm-commercial.php';
try{
 $root=realpath(dirname(__DIR__,3));$private=$root?realpath($root.'/private'):false;
 if(!$private||!str_starts_with(__DIR__,$private.DIRECTORY_SEPARATOR))throw new RuntimeException('checkout');
 $qa=require $private.'/crm-qa-db.php';$prod=require $private.'/intake-v3.php';
 if(!is_array($qa)||!is_array($prod)||($qa['mode']??'')!=='qa'||!str_starts_with((string)($qa['dsn']??''),'mysql:')||($qa['dsn']??null)===($prod['dsn']??null))throw new RuntimeException('qa');
 $db=new PDO($qa['dsn'],$qa['db_user'],$qa['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
 $name=(string)$db->query('SELECT DATABASE()')->fetchColumn();
 if(!preg_match('/(?:qa|staging)/i',$name)||str_contains((string)$prod['dsn'],'dbname='.$name.';'))throw new RuntimeException('qa');
 $db->exec("SET time_zone='+00:00'");
 $db->beginTransaction();$created=gmdate('Y-m-d H:i:s',time()-7200);
 $fixtures=[
  ['ad3f0001-0000-4000-8000-000000000001','Prueba Sintetica Comercial Nueva','qa-commercial-new@example.invalid','nuevo','facebook_organico','','',''],
  ['ad3f0002-0000-4000-8000-000000000002','Prueba Sintetica Comercial Contratada','qa-commercial-contract@example.invalid','contratado','facebook_pago','300000','300000','100000']
 ];
 foreach($fixtures as [$id,$label,$email,$stage,$source,$proposed,$contracted,$collected]){
  $q=$db->prepare('SELECT nombre,email,status FROM requests_v2 WHERE id=? FOR UPDATE');$q->execute([$id]);$old=$q->fetch(PDO::FETCH_ASSOC);
  if($old){
    if($old['nombre']!==$label||$old['email']!==$email||$old['status']!=='qa_sintetica')throw new RuntimeException('fixture distinta');
    continue;
  }
  $q=$db->prepare("INSERT INTO requests_v2 (id,created_at,nombre,email,telefono,privacy_version,consented_at,status) VALUES (?,?,?,?,NULL,'sm-intake-v3-1.1',?,'qa_sintetica')");
  $q->execute([$id,$created,$label,$email,$created]);
  $payload=['stage'=>$stage,'source'=>$source,'campaign_code'=>'QA_DEMO','first_contact_at'=>$stage==='nuevo'?'':cc_utc_to_local(gmdate('Y-m-d H:i:s',time()-3600)),'next_followup'=>'','fee_proposed'=>$proposed,'fee_contracted'=>$contracted,'collected'=>$collected,'loss_reason'=>''];
  if(!cc_save($db,$id,$payload,['username'=>'qa-commercial','role'=>'admin'],true))throw new RuntimeException('fixture');
 }
 $db->commit();echo "QA_DEMO_LISTA\n";
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fwrite(STDERR,"STOP: QA demo no preparada\n");exit(1);}
