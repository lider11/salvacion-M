<?php
declare(strict_types=1);
// Ejecutar exclusivamente desde checkout privado. No consultar solicitudes reales.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../backend/crm-commercial.php';
function expect(bool $b,string $test):void{if(!$b)throw new RuntimeException($test);}
function rejects(callable $f,string $test):void{try{$f();}catch(InvalidArgumentException $e){return;}throw new RuntimeException($test);}
$phase='configuracion QA';
try{
 $root=realpath(dirname(__DIR__,3));$private=$root?realpath($root.'/private'):false;
 if(!$private||!str_starts_with(__DIR__,$private.DIRECTORY_SEPARATOR))throw new RuntimeException('checkout privado requerido');
 $path=$private.'/crm-qa-db.php';$prodPath=$private.'/intake-v3.php';
 if(!is_file($path)||is_link($path)||!is_file($prodPath))throw new RuntimeException('configuracion QA separada no identificada');
 $qa=require $path;$prod=require $prodPath;
 if(!is_array($qa)||!is_array($prod)||($qa['mode']??'')!=='qa'||!str_starts_with((string)($qa['dsn']??''),'mysql:')||($qa['dsn']??null)===($prod['dsn']??null))throw new RuntimeException('destino no es QA');
 $db=new PDO($qa['dsn'],$qa['db_user'],$qa['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
 $dbname=(string)$db->query('SELECT DATABASE()')->fetchColumn();
 if(!preg_match('/(?:qa|staging)/i',$dbname)||str_contains((string)$prod['dsn'],'dbname='.$dbname.';'))throw new RuntimeException('nombre QA no confirmado');
 $db->exec("SET time_zone='+00:00'");
 $ddl=file_get_contents(__DIR__.'/../backend/migrations/20261225_crm_commercial_v1.sql');
 if($ddl===false)throw new RuntimeException('migracion no encontrada');
 $phase='migracion QA';$db->exec($ddl);
 $q=$db->query("SELECT COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema=DATABASE() AND table_name='crm_commercial_v1' AND referenced_table_name='requests_v2' AND delete_rule='CASCADE'");
 expect((int)$q->fetchColumn()===1,'retencion cascade');
 $phase='pruebas sinteticas';$db->beginTransaction();
 $id=sprintf('%08s-%04s-4%03s-8%03s-%012s',bin2hex(random_bytes(4)),bin2hex(random_bytes(2)),substr(bin2hex(random_bytes(2)),0,3),substr(bin2hex(random_bytes(2)),0,3),bin2hex(random_bytes(6)));
 $entered=gmdate('Y-m-d H:i:s',time()-3600);
 $stmt=$db->prepare("INSERT INTO requests_v2 (id,created_at,nombre,email,telefono,privacy_version,consented_at,status) VALUES (?,?,?,'commercial-test@example.invalid',NULL,'sm-intake-v3-1.1',?,'qa_sintetica')");
 $stmt->execute([$id,$entered,'Prueba Sintetica Comercial',$entered]);
 $sample=['stage'=>'contratado','source'=>'facebook_pago','campaign_code'=>'QA_SM_4','first_contact_at'=>cc_utc_to_local(gmdate('Y-m-d H:i:s',time()-1800)),'next_followup'=>(new DateTimeImmutable('tomorrow',new DateTimeZone('America/Bogota')))->format('Y-m-d'),'fee_proposed'=>'300000','fee_contracted'=>'300000','collected'=>'100000','loss_reason'=>''];
 $record=['created_at'=>$entered,'status'=>'qa_sintetica'];
 expect(cc_validate($sample,$record,true)['collected']==='100000','validacion');
 rejects(fn()=>cc_validate(array_replace($sample,['collected'=>'400000']),$record,true),'recaudo excesivo');
 rejects(fn()=>cc_validate(array_replace($sample,['campaign_code'=>'nombre persona']),$record,true),'codigo campaña');
 rejects(fn()=>cc_validate($sample,['created_at'=>$entered,'status'=>'nueva'],false),'contratacion no confirmada');
 rejects(fn()=>cc_validate(array_replace($sample,['stage'=>'no_convertido','loss_reason'=>'']),$record,true),'motivo requerido');
 rejects(fn()=>cc_validate(array_replace($sample,['first_contact_at'=>'2025-02-30T10:00']),$record,true),'fecha invalida');
 rejects(fn()=>cc_validate(array_replace($sample,['fee_proposed'=>'1e6']),$record,true),'monto no entero');
 expect(cc_save($db,$id,$sample,['username'=>'qa-commercial','role'=>'admin'],true),'guardar QA');
 $row=cc_get($db,$id,true);
 expect($row!==null&&$row['stage']==='contratado'&&(string)$row['collected']==='100000','persistencia');
 expect(($row['status']??'')==='qa_sintetica','estado legal intacto');
 expect((int)(cc_totals($db,true)['classified']??0)>=1,'indicadores');
 expect(is_array(cc_breakdown($db,true)['stage']??null),'distribucion');
 expect(is_array(cc_list($db,true,'contratado',1)['rows']??null),'listado');
 expect(cc_get($db,$id,false)===null,'aislamiento de datos sinteticos');
 expect(cc_save($db,$id,$sample,['username'=>'qa-commercial','role'=>'viewer'],true)===false,'bloquear no admin');
 $db->prepare('DELETE FROM requests_v2 WHERE id=? AND status=\'qa_sintetica\'')->execute([$id]);
 $check=$db->prepare('SELECT COUNT(*) FROM crm_commercial_v1 WHERE request_id=?');$check->execute([$id]);
 expect((int)$check->fetchColumn()===0,'borrado en cascada');
 $db->rollBack();
 echo "QA_COMERCIAL_PASS — validación, persistencia, aislamiento, cascada; transacción revertida.\n";
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fwrite(STDERR,"QA_COMERCIAL_FAIL: ".$phase."\n");exit(1);}
