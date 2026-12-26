/* Salvación M | candidato v2, inerte por defecto. No contiene credenciales. */
(function () {
  'use strict';
  function normalizePhone(input) {
    if (typeof input !== 'string' || input.length > 25 || !/^\+?[0-9 ()-]+$/.test(input.trim())) return null;
    const value = input.trim();
    const digits = value.replace(/\D/g, '');
    if (!value.startsWith('+')) return digits.length === 10 ? '+57' + digits : null;
    if (!/^[1-9][0-9]{6,14}$/.test(digits)) return null;
    if (digits.startsWith('57') && digits.length !== 12) return null;
    return '+' + digits;
  }
  function validate(nombre, telefono, consentimiento) {
    const issues = {};
    nombre = typeof nombre === 'string' ? nombre.trim() : '';
    const normalized = normalizePhone(telefono);
    if ([...nombre].length < 3 || [...nombre].length > 100 || !/^[\p{L}\p{M} .’'\-]+$/u.test(nombre) || !/\p{L}/u.test(nombre)) issues.nombre = 'Escribe un nombre válido de 3 a 100 caracteres.';
    if (!normalized) issues.telefono = 'Escribe un número colombiano de 10 dígitos o un número internacional con +.';
    if (consentimiento !== true) issues.consentimiento = 'Autoriza el tratamiento para recibir una llamada.';
    return {issues, nombre, telefono: normalized};
  }
  if (typeof module !== 'undefined' && module.exports) module.exports = {normalizePhone, validate};
  if (typeof document === 'undefined') return;
  const form = document.getElementById('orientacion-form');
  if (!form) return;
  const submit = form.querySelector('.contacto-enviar');
  const status = document.getElementById('contacto-estado');
  const consent = form.elements.consentimiento;
  let attempted = false;
  // Incluso si se cambia la interfaz, el servidor exige autorización de lanzamiento.
  const enabled = form.dataset.intakeEnabled === 'true' && form.dataset.previewOnly === 'false' &&
    form.dataset.stagingSynthetic === 'false' && location.protocol === 'https:' &&
    location.origin === form.dataset.siteOrigin && /^[\w.-]{1,80}$/.test(form.dataset.privacyVersion || '') &&
    !form.dataset.privacyVersion.includes('borrador');
  function show(kind, text) { status.hidden = false; status.className = 'contacto-estado is-' + kind; status.textContent = text; }
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (!enabled || attempted) return;
    const result = validate(form.elements.nombre.value, form.elements.telefono.value, consent.checked);
    for (const field of ['nombre','telefono','consentimiento']) {
      const err = document.getElementById('contacto-' + field + '-error');
      const problem = result.issues[field] || '';
      err.hidden = !problem; err.textContent = problem;
      form.elements[field].setAttribute('aria-invalid', String(Boolean(problem)));
    }
    if (Object.keys(result.issues).length) { show('error', 'Revisa los campos indicados. No se ha enviado nada.'); return; }
    attempted = true; submit.disabled = true;
    const payload = {nombre: result.nombre, telefono: result.telefono, consentimiento: true, privacy_version: form.dataset.privacyVersion};
    show('info', 'Guardando tu solicitud...');
    try {
      const response = await fetch(new URL('/api/requests-v2.php', location.origin), {
        method: 'POST', credentials: 'same-origin', redirect: 'error', cache:'no-store',
        headers: {'Content-Type': 'application/json', Accept: 'application/json'}, body: JSON.stringify(payload)
      });
      const data = await response.json();
      if (response.status === 201 && data.ok === true && /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(data.id || '')) {
        form.reset(); show('ok', 'Solicitud registrada. Código: ' + data.id + '.'); return;
      }
      if (response.status === 422 && data.error === 'validation_failed') { attempted = false; submit.disabled = !consent.checked; show('error', 'El servidor rechazó los datos. Revisa la información y la política vigente.'); return; }
      if (response.status === 429 && data.error === 'rate_limit_exceeded') { show('error','Límite temporal alcanzado. No se guardó la solicitud.'); return; }
      if (response.status === 403 && data.error === 'intake_disabled') { show('error','La recepción aún no está habilitada. No se guardó la solicitud.'); return; }
      show('error','No pudimos confirmar el guardado. No reenvíes; contacta a Salvación M.');
    } catch { show('error','No pudimos confirmar el guardado. No reenvíes; contacta a Salvación M.'); }
  });
  if (!enabled) { submit.disabled = true; return; }
  form.querySelectorAll('fieldset[disabled]').forEach(x => x.disabled = false);
  consent.disabled = false; submit.disabled = !consent.checked;
  document.getElementById('contacto-disponibilidad').textContent = 'Solicita que te contactemos. No incluyas información clínica.';
  const notice = document.getElementById('contacto-politica-estado');
  notice.textContent = 'Marca la casilla si autorizas el tratamiento para responder tu solicitud.';
  consent.addEventListener('change', () => { submit.disabled = attempted || !consent.checked; });
})();
