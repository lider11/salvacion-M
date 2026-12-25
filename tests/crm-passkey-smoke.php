<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require $argv[1];require dirname(__DIR__).'/backend/crm-passkey.php';
function ok(bool $v,string $n):void{if(!$v)throw new RuntimeException($n);echo 'PASS '.$n.PHP_EOL;}
function rejected(callable $f,string $n):void{try{$f();}catch(Throwable $e){ok(true,$n);return;}throw new RuntimeException('not rejected: '.$n);}
function client(string $type,string $challenge,string $origin='https://salvacionm.site'):string{return json_encode(['type'=>$type,'challenge'=>crm_pk_enc($challenge),'origin'=>$origin,'crossOrigin'=>false],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);}
function cborBytes(string $b):string{$n=strlen($b);if($n<24)return chr(0x40+$n).$b;if($n<256)return "\x58".chr($n).$b;return "\x59".pack('n',$n).$b;}
try{
 ok(crm_pk_dec(crm_pk_enc(random_bytes(1)),1)!=='','base64url');
 rejected(fn()=>crm_pk_dec('bad!'),'encoding invalid');
 $lib=new \ReportUri\Passkeys\WebAuthn('Salvación M','salvacionm.site',true);
 $user=random_bytes(32);$id=random_bytes(32);$opts=$lib->getCreateArgs($user,'daniel','Salvación M',90,'required',true,false);
 ok($opts->publicKey->authenticatorSelection->authenticatorAttachment==='platform'&&$opts->publicKey->authenticatorSelection->userVerification==='required','platform and UV required');
 $ch=$lib->getChallenge()->getBinaryString();
 $key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);if(!$key)throw new RuntimeException('openssl EC');
 $detail=openssl_pkey_get_details($key);$x=str_pad($detail['ec']['x'],32,"\0",STR_PAD_LEFT);$y=str_pad($detail['ec']['y'],32,"\0",STR_PAD_LEFT);
 $cose="\xa5\x01\x02\x03\x26\x20\x01\x21".cborBytes($x)."\x22".cborBytes($y);
 $rp=hash('sha256','salvacionm.site',true);
 $auth=$rp."\x45".pack('N',0).str_repeat("\0",16).pack('n',strlen($id)).$id.$cose;
 $att="\xa3\x63fmt\x64none\x67attStmt\xa0\x68authData".cborBytes($auth);
 $cd=client('webauthn.create',$ch);crm_pk_origin($cd,'webauthn.create');
 $reg=$lib->processCreate($cd,$att,$ch,true,true);ok(hash_equals($reg->credentialId,$id)&&is_string($reg->credentialPublicKey),'synthetic credential registration');
 rejected(fn()=>crm_pk_origin(client('webauthn.create',$ch,'https://example.invalid'),'webauthn.create'),'exact origin');
 $opts=$lib->getGetArgs([$id],90,false,false,false,false,true,true);ok($opts->publicKey->userVerification==='required','assertion UV required');
 $ch=$lib->getChallenge()->getBinaryString();$cd=client('webauthn.get',$ch);
 $auth=$rp."\x05".pack('N',1);openssl_sign($auth.hash('sha256',$cd,true),$sig,$key,OPENSSL_ALGO_SHA256);
 $lib->processGet($cd,$auth,$sig,$reg->credentialPublicKey,$ch,0,true,true);ok($lib->getSignatureCounter()===1,'synthetic assertion valid');
 rejected(fn()=>$lib->processGet($cd,$auth,$sig,$reg->credentialPublicKey,random_bytes(32),0,true,true),'wrong challenge rejected');
 rejected(fn()=>$lib->processGet($cd,$auth,random_bytes(64),$reg->credentialPublicKey,$ch,0,true,true),'wrong signature rejected');
 $bad=$rp."\x01".pack('N',2);openssl_sign($bad.hash('sha256',$cd,true),$sig2,$key,OPENSSL_ALGO_SHA256);
 rejected(fn()=>$lib->processGet($cd,$bad,$sig2,$reg->credentialPublicKey,$ch,0,true,true),'no UV rejected');
 rejected(fn()=>$lib->processGet($cd,$auth,$sig,$reg->credentialPublicKey,$ch,1,true,true),'counter replay rejected');
 $_SESSION=[];crm_pk_challenge('login',$lib,'epoch');crm_pk_take('login');rejected(fn()=>crm_pk_take('login'),'challenge only once');
 $token=bin2hex(random_bytes(32));$state=['grant_hash'=>hash('sha256',$token),'grant_exp'=>time()+60,'credential'=>null];
 ok(crm_pk_grant($state,$token),'enrollment grant valid');
 ok(!crm_pk_grant($state,str_repeat('a',64)),'wrong enrollment grant');
 $state['grant_exp']=time()-1;ok(!crm_pk_grant($state,$token),'expired enrollment grant');
 echo "CRM_PASSKEY_SMOKE_PASS\n";
}catch(Throwable $e){fwrite(STDERR,'PASSKEY_QA_FAIL: '.$e->getMessage().PHP_EOL);exit(1);}
