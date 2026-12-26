<?php
declare(strict_types=1);
// Private WebAuthn adapter. report-uri/passkeys-php v2.0.1, pinned and installed outside public_html.
function crm_pk_private():string{
 $p=realpath(dirname(__DIR__).'/private');if(!$p||!is_dir($p))throw new RuntimeException('private');return $p;
}
function crm_pk_lib():\ReportUri\Passkeys\WebAuthn{
 $p=crm_pk_private().'/passkeys-php/src/WebAuthn.php';
 if(!is_file($p)||!extension_loaded('openssl'))throw new RuntimeException('library');
 require_once $p;
 return new \ReportUri\Passkeys\WebAuthn('Salvación M','salvacionm.site',true);
}
function crm_pk_enc(string $s):string{return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}
function crm_pk_dec(mixed $s,int $max=65536):string{
 if(!is_string($s)||$s===''||strlen($s)>$max*2||!preg_match('/^[A-Za-z0-9_-]+$/D',$s))throw new RuntimeException('encoding');
 $b=base64_decode(strtr($s,'-_','+/'),true);
 if($b===false||strlen($b)>$max||!hash_equals(crm_pk_enc($b),$s))throw new RuntimeException('encoding');return $b;
}
function crm_pk_state(callable $fn,bool $init=false):mixed{
 $dir=crm_pk_private();$lock=$dir.'/crm-passkey.lock';$file=$dir.'/crm-passkey.json';
 if(is_link($lock)||is_link($file))throw new RuntimeException('state path');
 $h=fopen($lock,'c+');if(!$h)throw new RuntimeException('lock');chmod($lock,0600);
 try{
  if(!flock($h,LOCK_EX))throw new RuntimeException('lock');
  $before=is_file($file)?file_get_contents($file):null;
  if($before===false||($before===null&&!$init))throw new RuntimeException('state missing');
  $state=$before===null?['user_id'=>bin2hex(random_bytes(32)),'credential'=>null,'grant_hash'=>null,'grant_exp'=>0]:json_decode($before,true,12,JSON_THROW_ON_ERROR);
  if(!is_array($state)||!preg_match('/^[0-9a-f]{64}$/D',(string)($state['user_id']??'')))throw new RuntimeException('state invalid');
  $result=$fn($state);
  $out=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
  if($out!==$before){
   $t=tempnam($dir,'.pk-');if(!$t)throw new RuntimeException('state temp');
   if(!chmod($t,0600)||file_put_contents($t,$out)!==strlen($out)||!rename($t,$file)){@unlink($t);throw new RuntimeException('state write');}
  }
  return $result;
 }finally{flock($h,LOCK_UN);fclose($h);}
}
function crm_pk_enroll_token(bool $replace=false):string{
 if(PHP_SAPI!=='cli')throw new RuntimeException('CLI only');
 return crm_pk_state(function(array &$s)use($replace):string{
  if($s['credential']!==null&&!$replace)throw new RuntimeException('credential already enrolled');
  // On explicit recovery, keep the current key usable until a replacement completes.
  $t=bin2hex(random_bytes(32));$s['grant_hash']=hash('sha256',$t);$s['grant_exp']=time()+600;$s['replace']=$replace;
  return $t;
 },true);
}
function crm_pk_grant(array $s,mixed $t):bool{
 return is_string($t)&&preg_match('/^[a-f0-9]{64}$/D',$t)&&is_string($s['grant_hash']??null)&&(int)$s['grant_exp']>=time()&&hash_equals($s['grant_hash'],hash('sha256',$t))&&($s['credential']===null||($s['replace']??false)===true);
}
function crm_pk_origin(string $client,string $type):void{
 $d=json_decode($client,true,12,JSON_THROW_ON_ERROR);
 if(!is_array($d)||($d['type']??null)!==$type||($d['origin']??null)!=='https://salvacionm.site'||(isset($d['crossOrigin'])&&$d['crossOrigin']!==false)||isset($d['topOrigin']))throw new RuntimeException('origin');
}
function crm_pk_challenge(string $action,\ReportUri\Passkeys\WebAuthn $lib,?string $grant=null):void{
 $_SESSION['pk_ceremony']=['action'=>$action,'challenge'=>crm_pk_enc($lib->getChallenge()->getBinaryString()),'exp'=>time()+120,'grant'=>$grant];
}
function crm_pk_take(string $action):array{
 $c=$_SESSION['pk_ceremony']??null;unset($_SESSION['pk_ceremony']);
 if(!is_array($c)||($c['action']??null)!==$action||($c['exp']??0)<time())throw new RuntimeException('challenge');
 $c['challenge']=crm_pk_dec($c['challenge'],64);return $c;
}
function crm_pk_response(array $p):array{
 $data=$p['payload']??null;if(!is_string($data)||strlen($data)>100000)throw new RuntimeException('payload');
 $d=json_decode($data,true,10,JSON_THROW_ON_ERROR);if(!is_array($d)||($d['type']??null)!=='public-key')throw new RuntimeException('payload');
 return $d;
}
function crm_pk_json(array $d,int $status=200):never{
 http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($d,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);exit;
}
function crm_pk_rate(array $config):void{
 $db=crm_db($config);$ip=$_SERVER['REMOTE_ADDR']??'';
 // Network-bound attempt key, not a globally lockable single username.
 $k='pk_'.substr(hash_hmac('sha256',$ip,$config['throttle_key']),0,32);
 if(!crm_attempt($db,$k,$config['throttle_key'],$ip))crm_pk_json(['ok'=>false,'message'=>'Espera unos minutos antes de intentar de nuevo.'],429);
}
function crm_pk_dispatch(array $config,string $action,array $p):never{
 if(($_SERVER['HTTP_ORIGIN']??'')!=='https://salvacionm.site')crm_pk_json(['ok'=>false,'message'=>'Petición no autorizada.'],403);
 if(($config['mode']??'')!=='production'||($config['username']??'')!=='daniel')crm_pk_json(['ok'=>false,'message'=>'Acceso no disponible.'],503);
 try{
  $lib=crm_pk_lib();
  if($action==='pk_register_begin'){
   crm_pk_rate($config);
   $token=$p['token']??null;
   $args=crm_pk_state(function(array &$s)use($token,$lib){
     if(!crm_pk_grant($s,$token))throw new RuntimeException('grant');
     $a=$lib->getCreateArgs(hex2bin($s['user_id']),'daniel','Salvación M',90,'required',true,false);
     crm_pk_challenge('register',$lib,hash('sha256',$token));return $a->publicKey;
   });
   crm_pk_json(['ok'=>true,'publicKey'=>$args]);
  }
  if($action==='pk_register_finish'){
   $c=crm_pk_take('register');$d=crm_pk_response($p);$client=crm_pk_dec($d['clientDataJSON']??null,4096);crm_pk_origin($client,'webauthn.create');
   if(($d['attachment']??null)!=='platform')throw new RuntimeException('platform required');
   $id=crm_pk_dec($d['rawId']??null,1024);$att=crm_pk_dec($d['attestationObject']??null,65536);
   $data=$lib->processCreate($client,$att,$c['challenge'],true,true);
   if(!is_string($data->credentialId)||!hash_equals($id,$data->credentialId)||!is_string($data->credentialPublicKey))throw new RuntimeException('credential');
   crm_pk_state(function(array &$s)use($c,$data,$id):void{
      if(!is_string($s['grant_hash']??null)||!is_string($c['grant']??null)||!hash_equals($s['grant_hash'],$c['grant'])||(int)$s['grant_exp']<time()||($s['credential']!==null&&($s['replace']??false)!==true))throw new RuntimeException('grant used');
      $s['credential']=['id'=>crm_pk_enc($id),'public_key'=>$data->credentialPublicKey,'counter'=>$data->signatureCounter??0,'epoch'=>bin2hex(random_bytes(16))];
      $s['grant_hash']=null;$s['grant_exp']=0;$s['replace']=false;
   });
   crm_pk_json(['ok'=>true]);
  }
  if($action==='pk_login_begin'){
   crm_pk_rate($config);
   $args=crm_pk_state(function(array &$s)use($lib){
    $k=$s['credential']??null;if(!is_array($k))throw new RuntimeException('not enrolled');
    $a=$lib->getGetArgs([crm_pk_dec($k['id'],1024)],90,false,false,false,false,true,true);
    crm_pk_challenge('login',$lib,$k['epoch']);return $a->publicKey;
   });
   crm_pk_json(['ok'=>true,'publicKey'=>$args]);
  }
  if($action==='pk_login_finish'){
   $c=crm_pk_take('login');$d=crm_pk_response($p);$client=crm_pk_dec($d['clientDataJSON']??null,4096);crm_pk_origin($client,'webauthn.get');
   $id=crm_pk_dec($d['rawId']??null,1024);$auth=crm_pk_dec($d['authenticatorData']??null,4096);$sig=crm_pk_dec($d['signature']??null,4096);
   $epoch=crm_pk_state(function(array &$s)use($c,$d,$lib,$client,$id,$auth,$sig){
     $k=$s['credential']??null;if(!is_array($k)||!is_string($c['grant']??null)||!hash_equals($k['epoch'],$c['grant'])||!hash_equals(crm_pk_dec($k['id'],1024),$id))throw new RuntimeException('credential');
     if(isset($d['userHandle'])&&$d['userHandle']!==null&&!hash_equals(hex2bin($s['user_id']),crm_pk_dec($d['userHandle'],64)))throw new RuntimeException('user');
     $lib->processGet($client,$auth,$sig,$k['public_key'],$c['challenge'],(int)$k['counter'],true,true);
     $s['credential']['counter']=$lib->getSignatureCounter()??0;
     return $k['epoch'];
   });
   $db=crm_db($config);crm_audit($db,'daniel','login');
   session_regenerate_id(true);$_SESSION['crm_user']=['username'=>'daniel','role'=>'admin'];$_SESSION['crm_start']=time();$_SESSION['crm_last']=time();$_SESSION['crm_auth_version']=$config['auth_version'];$_SESSION['crm_auth_kind']='passkey';$_SESSION['crm_pk_epoch']=$epoch;$_SESSION['csrf']=bin2hex(random_bytes(32));
   crm_pk_json(['ok'=>true]);
  }
  crm_pk_json(['ok'=>false,'message'=>'Petición no autorizada.'],403);
 }catch(Throwable $e){error_log('crm passkey ceremony rejected');crm_pk_json(['ok'=>false,'message'=>'No se pudo verificar el acceso. Para vincular el equipo utiliza un enlace vigente de Hostinger.'],403);}
}
function crm_pk_session_valid():bool{
 if(($_SESSION['crm_auth_kind']??'')!=='passkey'||!is_string($_SESSION['crm_pk_epoch']??null))return false;
 try{return crm_pk_state(fn(array &$s):bool=>is_array($s['credential']??null)&&hash_equals($s['credential']['epoch'],$_SESSION['crm_pk_epoch']));}catch(Throwable $e){return false;}
}
