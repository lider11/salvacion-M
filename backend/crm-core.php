<?php
declare(strict_types=1);
// CRM recuperado de v1, adaptado a requests_v2 / formulario V3. Solo backend privado.
function crm_e(string $text):string{return htmlspecialchars($text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function crm_private_file(string $name):array{
 $file=realpath(__DIR__.'/../private/'.$name);$private=realpath(__DIR__.'/../private');$root=realpath($_SERVER['DOCUMENT_ROOT']??'');
 if(!$file||!$private||!str_starts_with($file,$private.DIRECTORY_SEPARATOR)||(PHP_SAPI!=='cli'&&(!$root||str_starts_with($file,rtrim($root,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))))throw new RuntimeException('config');
 $c=require $file;if(!is_array($c))throw new RuntimeException('config');return $c;
}
function crm_config():array{
 $c=crm_private_file('crm-config.php');if(($c['enabled']??false)!==true||!in_array($c['mode']??'',['qa','production'],true)||!preg_match('/^[a-f0-9]{64}$/D',(string)($c['throttle_key']??''))||!preg_match('/^[a-f0-9]{32}$/D',(string)($c['auth_version']??'')))throw new RuntimeException('disabled');return $c;
}
function crm_db(array $c):PDO{
 $src=$c['mode']==='production'?'intake-v3.php':'crm-qa-db.php';$db=crm_private_file($src);
 if(!str_starts_with((string)($db['dsn']??''),'mysql:')||($c['mode']==='production'&&(($db['mode']??'')!=='production'||($db['approved']??false)!==true))||($c['mode']==='qa'&&($db['mode']??'')!=='qa'))throw new RuntimeException('db');
 $p=new PDO($db['dsn'],$db['db_user'],$db['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);$p->exec("SET time_zone='+00:00'");return $p;
}
function crm_session_start():void{
 if(session_status()===PHP_SESSION_ACTIVE)return;
 if(($_SERVER['HTTPS']??'')===''||($_SERVER['HTTPS']??'')==='off'||($_SERVER['HTTP_HOST']??'')!=='salvacionm.site')throw new RuntimeException('https');
 $dir=realpath(__DIR__.'/../private/crm-sessions');if(!$dir||!is_dir($dir)||!is_writable($dir))throw new RuntimeException('session');
 session_save_path($dir);ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.gc_maxlifetime','1800');
 session_name('SMCRMSESSID');session_set_cookie_params(['lifetime'=>0,'path'=>'/crm','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);if(!session_start())throw new RuntimeException('session');
 if(!isset($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
}
function crm_password_hash(string $password):string{
 if(mb_strlen($password,'UTF-8')<16||strlen($password)>64||str_contains($password,"\0"))throw new InvalidArgumentException('password');
 return defined('PASSWORD_ARGON2ID')?password_hash($password,PASSWORD_ARGON2ID,['memory_cost'=>19456,'time_cost'=>2,'threads'=>1]):password_hash($password,PASSWORD_BCRYPT,['cost'=>12]);
}
function crm_authorize_user(array $c,string $username,string $password):?array{
 if(strlen($username)>64||strlen($password)>64||str_contains($password,"\0"))return null;
 // One privileged owner account only. Always verify the configured hash, even for an unknown user.
 $known=is_string($c['username']??null)?$c['username']:'';$hash=(string)($c['password_hash']??'');
 $verified=password_verify($password,$hash);if(!$verified||!hash_equals($known,$username)||$known==='')return null;return ['username'=>$known,'role'=>'admin'];
}
function crm_current_user(array $c):?array{
 $u=$_SESSION['crm_user']??null;$now=time();
 if(!is_array($u)||($u['role']??'')!=='admin'||($u['username']??'')!==($c['username']??null)||!hash_equals((string)$c['auth_version'],(string)($_SESSION['crm_auth_version']??''))||($now-(int)($_SESSION['crm_last']??0))>1800||($now-(int)($_SESSION['crm_start']??0))>28800){unset($_SESSION['crm_user'],$_SESSION['crm_last'],$_SESSION['crm_start'],$_SESSION['crm_auth_version']);return null;}
 $_SESSION['crm_last']=$now;return $u;
}
function crm_token_valid(mixed $supplied):bool{return is_string($supplied)&&isset($_SESSION['csrf'])&&strlen($_SESSION['csrf'])===64&&hash_equals($_SESSION['csrf'],$supplied);}
function crm_uuid(string $id):bool{return (bool)preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/iD',$id);}
function crm_states(bool $qa=false):array{$s=['nueva'=>'Nueva','contactada'=>'Contactada / en revisión','sin_contrato'=>'Cerrada sin contrato','contratada'=>'Contratada','preservar'=>'Preservar por obligación legal'];if($qa)$s['qa_sintetica']='Prueba sintética';return $s;}
function crm_status(string $s,bool $qa=false):bool{return array_key_exists($s,crm_states($qa));}
function crm_scope(bool $qa):string{return $qa?"(privacy_version='sm-intake-v3-1.1' AND email LIKE '%@example.invalid' AND nombre LIKE 'Prueba Sintetica%')":"status <> 'qa_sintetica'";}
function crm_attempt(PDO $db,string $username,string $secret,string $ip):bool{
 $packed=inet_pton($ip);if($packed===false)throw new RuntimeException('network');if(strlen($packed)===16)$packed=substr($packed,0,8);
 $w=gmdate('Y-m-d H:i:s',intdiv(time(),900)*900);$pairs=['network'=>[hash_hmac('sha256','net:'.bin2hex($packed),$secret),20],'user'=>[hash_hmac('sha256','user:'.strtolower($username),$secret),5]];
 $db->beginTransaction();try{$allowed=true;foreach($pairs as $kind=>[$hash,$limit]){$q=$db->prepare('INSERT INTO crm_login_limits_v3 (kind,token_hash,window_start,attempt_count) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE attempt_count=LEAST(attempt_count+1,32767)');$q->execute([$kind,$hash,$w]);$q=$db->prepare('SELECT attempt_count FROM crm_login_limits_v3 WHERE kind=? AND token_hash=? AND window_start=?');$q->execute([$kind,$hash,$w]);if((int)$q->fetchColumn()>$limit)$allowed=false;}$db->commit();return $allowed;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function crm_audit(PDO $db,string $actor,string $action,?string $id=null,?string $old=null,?string $new=null):void{
 $q=$db->prepare('INSERT INTO crm_audit_v3 (request_id,actor,action,previous_value,new_value,created_at) VALUES (?,?,?,?,?,?)');$q->execute([$id,$actor,$action,$old,$new,gmdate('Y-m-d H:i:s')]);
}
function crm_counts(PDO $db,bool $qa):array{
 $q=$db->query('SELECT status,COUNT(*) AS n FROM requests_v2 WHERE '.crm_scope($qa).' GROUP BY status');$counts=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$counts[$r['status']]=(int)$r['n'];return $counts;
}
function crm_list(PDO $db,string $filter,int $page,bool $qa=false):array{
 $page=max(1,min(10000,$page));$off=($page-1)*20;$where=' WHERE '.crm_scope($qa).(crm_status($filter,$qa)?' AND status=:status':'');$q=$db->prepare('SELECT id,created_at,nombre,servicio,status FROM requests_v2'.$where.' ORDER BY created_at DESC,id DESC LIMIT 21 OFFSET '.$off);if(crm_status($filter,$qa))$q->bindValue(':status',$filter,PDO::PARAM_STR);$q->execute();$rows=$q->fetchAll(PDO::FETCH_ASSOC);return ['rows'=>array_slice($rows,0,20),'more'=>count($rows)>20,'page'=>$page];
}
function crm_detail(PDO $db,string $id,bool $qa=false):?array{
 if(!crm_uuid($id))return null;$q=$db->prepare('SELECT id,created_at,nombre,email,telefono,ciudad,servicio,descripcion,privacy_version,consented_at,detalle_consented_at,status FROM requests_v2 WHERE id=? AND '.crm_scope($qa));$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);return $r===false?null:$r;
}
function crm_update_status(PDO $db,string $id,string $next,array $actor,bool $qa=false):bool{
 if(!crm_uuid($id)||!crm_status($next,$qa)||($actor['role']??'')!=='admin')return false;
 $db->beginTransaction();try{$q=$db->prepare('SELECT status FROM requests_v2 WHERE id=? AND '.crm_scope($qa).' FOR UPDATE');$q->execute([$id]);$old=$q->fetchColumn();if(!is_string($old)||!crm_status($old,$qa)){$db->rollBack();return false;}if($old!==$next){$q=$db->prepare('UPDATE requests_v2 SET status=? WHERE id=?');$q->execute([$next,$id]);crm_audit($db,$actor['username'],'status_changed',$id,$old,$next);}$db->commit();return true;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
