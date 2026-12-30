/* Salvación M — formulario original ampliado, con detalle voluntario. */
(function(){
'use strict';
const SERVICES=new Set(['','negacion','medicamentos','citas','incapacidades','eps-ips','reclamacion']);
const words=/^[\p{L}\p{M} .’'\-]+$/u;
const str=x=>typeof x==='string'?x.trim():'';
const length=x=>[...x].length;
function normalizePhone(input){const v=str(input);if(!v)return '';if(v.length>25||!/^\+?[0-9 ()-]+$/.test(v))return null;const d=v.replace(/\D/g,'');if(!v.startsWith('+'))return d.length===10?'+57'+d:null;return /^[1-9][0-9]{6,14}$/.test(d)&&(!d.startsWith('57')||d.length===12)?'+'+d:null;}
function validate(raw){const issues={};const nombre=str(raw.nombre),email=str(raw.email).toLowerCase(),telefono=normalizePhone(raw.telefono),ciudad=str(raw.ciudad),servicio=str(raw.servicio),descripcion=str(raw.descripcion),consentimiento=raw.consentimiento===true,detalle_consentimiento=raw.detalle_consentimiento===true;
 if(length(nombre)<3||length(nombre)>100||!words.test(nombre)||!/\p{L}/u.test(nombre))issues.nombre='Escribe un nombre válido.';
 if(email.length>254||!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))issues.email='Escribe un correo válido.';
 if(telefono===null)issues.telefono='Escribe un teléfono válido o deja el campo vacío.';
 if(ciudad&&(length(ciudad)>100||!words.test(ciudad)||!/\p{L}/u.test(ciudad)))issues.ciudad='Escribe una ciudad válida.';
 if(!SERVICES.has(servicio))issues.servicio='Elige una opción válida o ninguna.';
 if(length(descripcion)>500||/[\x00-\x08\x0b\x0c\x0e-\x1f]/.test(descripcion))issues.descripcion='La descripción admite máximo 500 caracteres.';
 if(!consentimiento)issues.consentimiento='Autoriza el tratamiento para recibir orientación.';
 if((servicio||descripcion)&&!detalle_consentimiento)issues.detalle_consentimiento='Autoriza voluntariamente el detalle o deja ambos campos vacíos.';
 return {issues,payload:{nombre,email,telefono:telefono??'',ciudad,servicio,descripcion,consentimiento,detalle_consentimiento}};
}
if(typeof module!=='undefined'&&module.exports)module.exports={normalizePhone,validate};
if(typeof document==='undefined')return;
const form=document.getElementById('orientacion-form');if(!form||form.dataset.intakeVersion!=='v3')return;
const button=form.querySelector('.contacto-enviar'), status=document.getElementById('contacto-estado'),consent=form.elements.consentimiento,detail=form.elements.detalle_consentimiento;
const enabled=form.dataset.intakeEnabled==='true'&&form.dataset.previewOnly==='false'&&form.dataset.stagingSynthetic==='false'&&location.protocol==='https:'&&(location.origin===form.dataset.siteOrigin||location.origin==='https://www.salvacionm.site')&&form.dataset.privacyVersion==='sm-intake-v3-1.1';
let busy=false,uncertain=false,complete=false;
function show(kind,msg){status.hidden=false;status.className='contacto-estado is-'+kind;status.textContent=msg;}
function values(){return {nombre:form.elements.nombre.value,email:form.elements.email.value,telefono:form.elements.telefono.value,ciudad:form.elements.ciudad.value,servicio:form.elements.servicio.value,descripcion:form.elements.descripcion.value,consentimiento:consent.checked,detalle_consentimiento:detail.checked};}
function sync(){button.disabled=!enabled||busy||uncertain||complete||!consent.checked;}
function errors(issues){const summary=document.getElementById('contacto-errores'),list=summary.querySelector('ul');list.replaceChildren();for(const k of ['nombre','email','telefono','ciudad','servicio','descripcion','consentimiento','detalle_consentimiento']){const el=document.getElementById('contacto-'+k+'-error'),msg=issues[k]||'';if(el){el.hidden=!msg;el.textContent=msg;}if(msg){const li=document.createElement('li');li.textContent=msg;list.append(li);}}summary.hidden=!Object.keys(issues).length;if(!summary.hidden)summary.focus();}
form.addEventListener('submit',async e=>{e.preventDefault();if(!enabled||busy||uncertain||complete)return;const result=validate(values());errors(result.issues);if(Object.keys(result.issues).length){show('error','Revisa los campos indicados. No se ha enviado nada.');return;}busy=true;sync();const controls=[...form.querySelectorAll('input,textarea')].map(el=>[el,el.disabled]);controls.forEach(([el])=>el.disabled=true);form.setAttribute('aria-busy','true');show('info','Guardando tu solicitud...');try{
 const response=await fetch('/api/requests-v3.php',{method:'POST',credentials:'same-origin',redirect:'error',cache:'no-store',headers:{'Content-Type':'application/json',Accept:'application/json'},body:JSON.stringify({...result.payload,privacy_version:form.dataset.privacyVersion})});const d=await response.json();
 if(response.status===201&&d.ok===true&&/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(d.id||'')){complete=true;form.reset();show('ok','Solicitud registrada. Código: '+d.id);try{if(typeof window!=='undefined'&&typeof window.smGoogleAdsRecordLead==='function')window.smGoogleAdsRecordLead();}catch(_){/* La medición opcional nunca invalida el registro. */}return;}
 if(response.status===422&&d.error==='validation_failed'){show('error','El servidor rechazó los datos. Revisa la información.');return;}
 if(response.status===403){show('error','La recepción no está habilitada. No se guardó la solicitud.');return;}
 if(response.status===429){show('error','Límite temporal alcanzado. No se guardó la solicitud.');return;}
 uncertain=true;show('error','No pudimos confirmar el guardado. No reenvíes; contacta a Salvación M.');
 }catch(e){uncertain=true;show('error','No pudimos confirmar el guardado. No reenvíes; contacta a Salvación M.');}finally{busy=false;controls.forEach(([el,was])=>el.disabled=was);form.removeAttribute('aria-busy');sync();}});
if(enabled){form.querySelectorAll('fieldset[disabled],input[disabled],textarea[disabled]').forEach(el=>el.disabled=false);document.getElementById('contacto-disponibilidad').textContent='Datos de contacto para orientar tu solicitud. El servicio y la descripción son opcionales; no envíes datos clínicos.';consent.addEventListener('change',sync);}sync();
})();
