'use strict';
const btn=document.getElementById('pk-button'),msg=document.getElementById('pk-message'),csrf=document.getElementById('pk-csrf').value;
let grant=new URLSearchParams(location.hash.slice(1)).get('enroll');
if(grant){history.replaceState(null,'',location.pathname);btn.textContent='Vincular Windows Hello';}
function bytes(s){const q=s.replace(/-/g,'+').replace(/_/g,'/');return Uint8Array.from(atob(q+'='.repeat((4-q.length%4)%4)),c=>c.charCodeAt(0));}
function b64(a){return btoa(String.fromCharCode(...new Uint8Array(a))).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');}
function opts(p){p.challenge=bytes(p.challenge);if(p.user)p.user.id=bytes(p.user.id);for(const k of ['allowCredentials','excludeCredentials'])if(p[k])p[k]=p[k].map(c=>({...c,id:bytes(c.id)}));return p;}
async function call(action,params={}){const body=new URLSearchParams({csrf,action,...params});const r=await fetch('/crm/index.php',{method:'POST',credentials:'same-origin',cache:'no-store',body});let j;try{j=await r.json();}catch{throw Error('La sesión expiró. Abre el panel de nuevo.');}if(!r.ok||!j.ok)throw Error(j.message||'Acceso no disponible.');return j;}
async function login(){const o=await call('pk_login_begin');const c=await navigator.credentials.get({publicKey:opts(o.publicKey)});if(!c)throw Error('Acceso cancelado.');await call('pk_login_finish',{payload:JSON.stringify({type:c.type,rawId:b64(c.rawId),clientDataJSON:b64(c.response.clientDataJSON),authenticatorData:b64(c.response.authenticatorData),signature:b64(c.response.signature),userHandle:c.response.userHandle?b64(c.response.userHandle):null})});location.replace('/crm/index.php');}
btn.addEventListener('click',async()=>{btn.disabled=true;msg.textContent='';try{
 if(!window.PublicKeyCredential||!navigator.credentials||!(await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable()))throw Error('Configura Windows Hello en las opciones de inicio de sesión de Windows y vuelve a intentar.');
 if(grant){const o=await call('pk_register_begin',{token:grant});const c=await navigator.credentials.create({publicKey:opts(o.publicKey)});if(!c)throw Error('Vinculación cancelada.');await call('pk_register_finish',{payload:JSON.stringify({type:c.type,rawId:b64(c.rawId),attachment:c.authenticatorAttachment,clientDataJSON:b64(c.response.clientDataJSON),attestationObject:b64(c.response.attestationObject)})});grant=null;btn.textContent='Entrar con Windows Hello';msg.textContent='Equipo vinculado. Confirma Windows Hello una vez más para ingresar.';return;}
 await login();
 }catch(e){msg.textContent=e.name==='NotAllowedError'?'Operación cancelada o no completada. Inténtalo otra vez.':e.message;}finally{btn.disabled=false;}});
