(() => {
  const header = document.querySelector('.site-header');
  const toggle = header?.querySelector('.menu-toggle');
  const navigation = document.getElementById('primary-navigation');
  if (!toggle || !navigation) return;

  const mobile = window.matchMedia('(max-width: 600px)');

  function setOpen(open) {
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    navigation.hidden = mobile.matches && !open;
  }

  function syncViewport() {
    if (mobile.matches && navigation.contains(document.activeElement)) {
      toggle.hidden = false;
      toggle.focus();
    } else if (!mobile.matches && document.activeElement === toggle) {
      navigation.hidden = false;
      navigation.querySelector('a')?.focus();
    }
    toggle.hidden = !mobile.matches;
    setOpen(false);
  }

  toggle.addEventListener('click', () => {
    setOpen(toggle.getAttribute('aria-expanded') !== 'true');
  });

  header.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && mobile.matches && !navigation.hidden) {
      setOpen(false);
      toggle.focus();
    }
  });

  header.addEventListener('click', (event) => {
    if (mobile.matches && event.target.closest('a')) {
      if (navigation.contains(document.activeElement)) toggle.focus();
      setOpen(false);
    }
  });

  mobile.addEventListener('change', syncViewport);
  syncViewport();
})();

// Sprint 2: Preselección automática del servicio y autocompletado de asunto/mensaje
(() => {
  const servicesSection = document.getElementById('servicios');
  const contactSection = document.getElementById('contacto');
  const nameInput = document.getElementById('contacto-nombre');
  const subjectInput = document.getElementById('contacto-asunto'); // Opcional
  const messageInput = document.getElementById('contacto-descripcion');

  if (!contactSection) return;

  // Mapa de textos predefinidos según el atributo data-servicio
  const SERVICE_TEMPLATES = {
    negacion: { message: 'Hola, necesito orientación porque me han negado un servicio o procedimiento de salud.' },
    medicamentos: { message: 'Hola, necesito orientación por retrasos o falta de entrega de medicamentos.' },
    citas: { message: 'Hola, necesito orientación por demoras en citas médicas o autorizaciones.' },
    incapacidades: { message: 'Hola, necesito orientación sobre incapacidades y prestaciones.' },
    'eps-ips': { message: 'Hola, necesito orientación por dificultades para acceder a la atención en mi EPS o IPS.' },
    reclamacion: { message: 'Hola, necesito orientación sobre los canales disponibles para presentar una reclamación.' }
  };
  const generatedValues = new WeakMap();
  let focusTimer;
  messageInput?.form?.addEventListener('reset', () => generatedValues.delete(messageInput));

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  /**
   * Actualiza un campo solo si está vacío o si su contenido actual fue autogenerado.
   */
  const applyTemplateToField = (field, text) => {
    if (!field || !text) return;

    const isEmpty = field.value.trim() === '';
    const isAutofilled = field.value === generatedValues.get(field);

    if (isEmpty || isAutofilled) {
      field.value = text;
      generatedValues.set(field, text);
      field.dispatchEvent(new Event('input', { bubbles: true }));
    }
  };

  const selectServiceAndScroll = (serviceValue, updateHistory = true) => {
    if (!serviceValue) return false;

    const radio = contactSection.querySelector(
      `input[name="servicio"][value="${CSS.escape(serviceValue)}"]`
    );
    if (!radio || radio.disabled) return false;

    radio.checked = true;
    radio.dispatchEvent(new Event('change', { bubbles: true }));

    if (updateHistory && window.location.hash !== '#contacto') {
      window.history.pushState(null, '', '#contacto');
    }

    contactSection.scrollIntoView({
      behavior: reducedMotion.matches ? 'instant' : 'smooth',
      block: 'start'
    });

    const optionCard = radio.closest('.contacto-opcion');
    if (!reducedMotion.matches && optionCard?.animate) {
      optionCard.animate(
        [
          { boxShadow: '0 0 0 0 rgb(8 108 114 / 0%)' },
          { boxShadow: '0 0 0 4px rgb(8 108 114 / 35%)', offset: 0.35 },
          { boxShadow: '0 0 0 0 rgb(8 108 114 / 0%)' }
        ],
        { duration: 1100, easing: 'ease-out' }
      );
    }

    window.setTimeout(() => {
      (nameInput || radio).focus({ preventScroll: true });
    }, reducedMotion.matches ? 0 : 450);

    return true;
  };

  // 1. Delegación de eventos en #servicios
  servicesSection?.addEventListener('click', (event) => {
    if (
      event.defaultPrevented ||
      event.ctrlKey ||
      event.metaKey ||
      event.shiftKey ||
      event.altKey ||
      event.button !== 0
    ) {
      return;
    }

    const link = event.target.closest('.servicio-enlace[data-servicio]');
    if (!link) return;

    if (selectServiceAndScroll(link.dataset.servicio)) {
      event.preventDefault();
    }
  });

  // 2. Única fuente de verdad para sincronizar plantilla al cambiar el radio
  contactSection.addEventListener('change', (event) => {
    const target = event.target;
    if (target.matches('input[name="servicio"]') && target.checked && !target.disabled) {
      const template = Object.hasOwn(SERVICE_TEMPLATES, target.value)
        ? SERVICE_TEMPLATES[target.value]
        : null;

      if (template) {
        applyTemplateToField(subjectInput, template.subject);
        applyTemplateToField(messageInput, template.message);
      }
    }
  });
  // 3. Soporte inicial si la URL trae ?servicio=valor
  const initialService = new URLSearchParams(window.location.search).get('servicio');
  if (initialService) {
    selectServiceAndScroll(initialService, false);
  }
})();

// El servidor local habilita pruebas; el HTML público conserva la vista previa.
(() => {
  const form = document.getElementById('orientacion-form');
  if (!form || ['v2','v3'].includes(form.dataset.intakeVersion)) return;
  const localVersion = document.querySelector('meta[name="salvacion-local-privacy"]')?.content;
  const local = Boolean(localVersion) && ['127.0.0.1', 'localhost'].includes(location.hostname);
  let publicVersion = null;
  const submit = form.querySelector('.contacto-enviar');
  let sending = false;
  let pendingPayload;
  let pendingKey;
  const review = form.querySelector('.contacto-revisar');
  const summary = document.getElementById('contacto-errores');
  const list = summary.querySelector('ul');
  const status = document.getElementById('contacto-estado');
  const fields = {
    nombre: document.getElementById('contacto-nombre'),
    email: document.getElementById('contacto-email'),
    telefono: document.getElementById('contacto-telefono'),
    ciudad: document.getElementById('contacto-ciudad'),
    descripcion: document.getElementById('contacto-descripcion'),
    avisoLeido: document.getElementById('contacto-consentimiento')
  };
  const radios = [...form.querySelectorAll('input[name="servicio"]')];
  const textCharacters = /^[\p{L}\p{M} .’'\-]+$/u;
  let reviewing = false;
  let reviewed = false;

  function validate(focusSummary = false) {
    list.replaceChildren();
    let errors = 0;
    function show(key, message, controls) {
      const error = document.getElementById(`contacto-${key}-error`);
      error.textContent = message;
      error.hidden = !message;
      controls.forEach(control => {
        if (message) control.setAttribute('aria-invalid', 'true');
        else control.removeAttribute('aria-invalid');
      });
      if (!message) return;
      errors += 1;
      const item = document.createElement('li');
      const link = document.createElement('a');
      link.href = `#${controls[0].id}`;
      link.textContent = message;
      link.addEventListener('click', event => {
        event.preventDefault();
        controls[0].focus();
      });
      item.append(link);
      list.append(item);
    }
    const name = fields.nombre.value.trim();
    show('nombre', name.length < 3 || name.length > 100 || !textCharacters.test(name) || !/\p{L}/u.test(name)
      ? 'Nombre completo: escribe entre 3 y 100 caracteres con letras, espacios, apóstrofos o guiones.' : '', [fields.nombre]);
    const email = fields.email.value.trim();
    show('email', !email || email.length > 254 || fields.email.validity.typeMismatch
      ? 'Correo electrónico: escribe una dirección válida de hasta 254 caracteres.' : '', [fields.email]);
    const phone = fields.telefono.value.trim();
    const digits = phone.replace(/\D/g, '');
    show('telefono', phone && (phone.length > 25 || !/^\+?[\d ()\-]+$/.test(phone) || digits.length < 7 || digits.length > 15)
      ? 'Teléfono: usa entre 7 y 15 dígitos y solo + inicial, espacios, paréntesis o guiones.' : '', [fields.telefono]);
    const city = fields.ciudad.value.trim();
    show('ciudad', city && (city.length < 2 || city.length > 100 || !textCharacters.test(city) || !/\p{L}/u.test(city))
      ? 'Ciudad o municipio: escribe hasta 100 caracteres con letras, espacios, apóstrofos o guiones.' : '', [fields.ciudad]);
    show('servicio', publicVersion || radios.some(radio => radio.checked) ? '' : 'Servicio solicitado: selecciona una de las seis opciones.', radios);
    const description = fields.descripcion.value.trim();
    show('descripcion', !publicVersion && (description.length < 20 || description.length > 1000)
      ? 'Descripción: escribe entre 20 y 1000 caracteres, sin información médica sensible.' : '', [fields.descripcion]);
    show('consentimiento', fields.avisoLeido.checked
      ? '' : (publicVersion ? 'Autoriza el tratamiento para gestionar tu solicitud.' : 'Confirma que consultaste el aviso de privacidad en borrador.'), [fields.avisoLeido]);
    summary.hidden = errors === 0;
    status.hidden = false;
    status.className = `contacto-estado${errors ? ' is-error' : ' is-info'}`;
    status.textContent = errors
      ? 'Hay campos por corregir. No se envió ni se guardó ninguna solicitud.'
      : (publicVersion ? 'Datos revisados. Todavía no se ha enviado la solicitud.' : 'Revisión local completada. No se envió ni se guardó ninguna solicitud; la casilla solo confirma que consultaste un aviso en borrador.');
    if (focusSummary && errors) summary.focus();
    return errors === 0;
  }

  if (local) {
    form.dataset.previewOnly = 'false';
    submit.hidden = false;
    submit.disabled = false;
    submit.textContent = 'Enviar prueba local';
    document.getElementById('contacto-politica-estado').textContent = 'La casilla confirma una prueba con datos ficticios. No constituye aprobación del aviso para recibir datos reales.';
  }
  if (!local && location.protocol === 'https:' && window.isSecureContext && typeof crypto.randomUUID === 'function') {
    const availabilityController = new AbortController();
    const availabilityTimeout = setTimeout(() => availabilityController.abort(), 5000);
    fetch('/api/requests.php?availability=1', { credentials: 'same-origin', cache: 'no-store', signal: availabilityController.signal })
      .then(response => response.ok ? response.json() : null)
      .then(result => {
        if (result?.enabled !== true || result.privacy_version !== 'salvacion-contacto-v1') return;
        const consentLabel = fields.avisoLeido.closest('label').querySelector('span');
        const link = document.createElement('a');
        link.href = './privacidad.html';
        link.textContent = 'Política de Tratamiento de Datos Personales';
        consentLabel.replaceChildren('Autorizo a Daniel Enrique Vergel González Rubio, operador de Salvación M, a tratar mis datos de contacto para gestionar mi solicitud y contactarme. He consultado la ', link, ' y conozco mis derechos, que puedo ejercer en info@salvacionm.com. No debo suministrar datos sensibles.');
        fields.avisoLeido.checked = false;
        const serviceGroup = form.querySelector('.contacto-servicios');
        serviceGroup.hidden = true;
        serviceGroup.disabled = true;
        radios.forEach(radio => { radio.checked = false; radio.disabled = true; });
        fields.descripcion.value = '';
        fields.descripcion.disabled = true;
        fields.descripcion.closest('.contacto-campo').hidden = true;
        document.getElementById('contacto-politica-estado').textContent = 'Esta solicitud inicial solo recoge datos de contacto. No incluyas información médica.';
        const footerContact = document.querySelector('.footer-contact p');
        if (footerContact) footerContact.textContent = 'Puedes solicitar que nos pongamos en contacto contigo mediante el formulario.';
        const intro = document.querySelector('#contacto .contacto-intro');
        if (intro) intro.textContent = 'Déjanos tus datos de contacto. La consulta inicial es gratuita.';
        publicVersion = result.privacy_version;
        form.dataset.previewOnly = 'false';
        submit.hidden = false;
        submit.disabled = false;
        submit.textContent = 'Enviar solicitud';
        summary.hidden = true;
        status.hidden = true;
        reviewed = false;
      }).catch(() => {}).finally(() => clearTimeout(availabilityTimeout));
  }
  review.hidden = false;
  review.addEventListener('click', () => {
    if (reviewing) return;
    reviewing = true;
    reviewed = true;
    try { validate(true); } finally { reviewing = false; }
  });
  form.addEventListener('input', () => { if (reviewed && !sending) validate(); });
  form.addEventListener('change', () => { if (reviewed && !sending) validate(); });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (sending) return;
    if (!local && !publicVersion) {
      status.hidden = false;
      status.textContent = 'Envío bloqueado. La recepción segura y la política de datos no están verificadas. No se ha enviado ninguna solicitud.';
      return;
    }
    reviewed = true;
    if (!validate(true)) return;
    const payload = Object.fromEntries(['nombre', 'email', 'telefono', 'ciudad', 'descripcion'].map(key => [key, fields[key].value.trim()]));
    payload.servicio = publicVersion ? 'contacto-general' : form.querySelector('input[name="servicio"]:checked').value;
    if (publicVersion) payload.descripcion = '';
    payload.consentimiento = fields.avisoLeido.checked;
    payload.privacy_version = publicVersion || localVersion;
    const serialized = JSON.stringify(payload);
    if (serialized !== pendingPayload) {
      pendingPayload = serialized;
      pendingKey = crypto.randomUUID();
    }
    sending = true;
    const editable = [...form.querySelectorAll('input, textarea')].map(control => [control, control.disabled]);
    editable.forEach(([control]) => { control.disabled = true; });
    submit.disabled = true;
    review.disabled = true;
    form.setAttribute('aria-busy', 'true');
    status.textContent = publicVersion ? 'Enviando solicitud…' : 'Guardando prueba local…';
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 15000);
    try {
      const response = await fetch('/api/requests.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': pendingKey },
        credentials: 'same-origin', body: serialized, signal: controller.signal
      });
      const result = await response.json();
      if (response.status === 201 && result.ok === true && /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(result.id)) {
        form.reset();
        pendingPayload = undefined;
        pendingKey = undefined;
        reviewed = false;
        status.className = 'contacto-estado is-ok';
        status.textContent = publicVersion ? `Solicitud registrada. Identificador: ${result.id}. Esto no implica aceptación del caso.` : `Prueba guardada en este equipo. Identificador: ${result.id}. No se enviaron correos ni notificaciones.`;
      } else {
        status.className = 'contacto-estado is-error';
        const messages = {
          409: 'La clave del envío corresponde a datos distintos. Comprueba el registro local antes de repetir.',
          422: 'El servidor rechazó los datos o la versión de prueba. Revisa los campos.',
          429: 'Alcanzaste el límite de pruebas con este correo. Espera a la siguiente hora o usa otro correo ficticio.',
          403: 'El origen de la página no está autorizado. Abre la dirección indicada al iniciar el servidor.',
          500: 'No se pudo guardar la solicitud. Tus campos se conservan.',
          503: 'La configuración local no está disponible. Revisa el servidor.'
        };
        if (publicVersion) {
          messages[403] = 'El origen no está autorizado.';
          messages[409] = 'El envío anterior no coincide. Consulta antes de repetir.';
          messages[422] = 'El servidor rechazó los datos o la autorización. Revisa la información.';
          messages[429] = 'Límite de solicitudes alcanzado. Intenta más tarde.';
          messages[503] = 'La recepción no está disponible. No se confirmó el guardado.';
          messages[500] = 'No se pudo confirmar el registro. Conservamos los campos.';
        }
        status.textContent = messages[response.status] || 'No se pudo confirmar el guardado. No reenvíes automáticamente; comprueba el registro local.';
      }
    } catch {
      status.className = 'contacto-estado is-error';
      status.textContent = publicVersion ? 'No se pudo confirmar el guardado. La solicitud podría haberse registrado. Conservamos los campos y la clave del envío; no cambies los datos si necesitas reintentar.' : 'No se pudo confirmar el guardado. La conexión o la respuesta falló; podría haberse guardado. Conservamos los campos. Comprueba el registro local antes de repetir.';
    } finally {
      clearTimeout(timeout);
      sending = false;
      submit.disabled = false;
      review.disabled = false;
      editable.forEach(([control, disabled]) => { control.disabled = disabled; });
      form.removeAttribute('aria-busy');
    }
  });
})();

(() => {
  const section = document.querySelector('[data-hero-parallax]');
  const media = section?.querySelector('.hero-parallax-media');
  const photo = media?.querySelector('img');
  const skipButton = section?.querySelector('[data-hero-skip]');
  if (!section || !media || !photo) return;

  // Dissolve cinematográfico: hold breve + crossfade lento (sin shatter).
  const HOLD_MS = 400;
  const FADE_MS = 5200;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let holdTimer = 0;
  let fadeTimer = 0;
  let settled = false;

  function settle() {
    if (settled) return;
    settled = true;
    window.clearTimeout(holdTimer);
    window.clearTimeout(fadeTimer);
    section.classList.add('is-revealing', 'is-settled');
    media.replaceChildren();
    if (skipButton) {
      skipButton.hidden = true;
      skipButton.setAttribute('aria-hidden', 'true');
    }
  }

  function beginReveal() {
    if (settled) return;
    section.classList.add('is-revealing');
    fadeTimer = window.setTimeout(settle, FADE_MS);
  }

  function start() {
    if (reduceMotion.matches) {
      settle();
      return;
    }

    const arm = () => {
      holdTimer = window.setTimeout(beginReveal, HOLD_MS);
    };

    if (photo.complete) arm();
    else photo.addEventListener('load', arm, { once: true });
  }

  skipButton?.addEventListener('click', () => {
    settle();
    section.querySelector('.hero-actions .btn-primary')?.focus({ preventScroll: true });
  });

  start();
})();

(() => {
  const consultationLink = document.querySelector('.hero .btn-primary[href="#contacto"]');
  const contactTitle = document.getElementById('contacto-titulo');
  const contactContent = document.querySelector('#contacto .contacto-form');
  if (!consultationLink || !contactTitle || !contactContent) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let destinationEffect;
  let rippleEffect;
  let ripple;
  let activation = 0;

  consultationLink.addEventListener('click', async (event) => {
    if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;

    event.preventDefault();
    rippleEffect?.cancel();
    const currentActivation = ++activation;
    ripple?.remove();
    if (!reducedMotion.matches && typeof consultationLink.animate === 'function') {
      const bounds = consultationLink.getBoundingClientRect();
      const x = event.detail === 0 ? bounds.width / 2 : event.clientX - bounds.left;
      const y = event.detail === 0 ? bounds.height / 2 : event.clientY - bounds.top;
      const diameter = 2 * Math.hypot(Math.max(x, bounds.width - x), Math.max(y, bounds.height - y));
      const wave = document.createElement('span');
      wave.className = 'consultation-ripple';
      wave.setAttribute('aria-hidden', 'true');
      Object.assign(wave.style, { left: `${x}px`, top: `${y}px`, width: `${diameter}px`, height: `${diameter}px` });
      consultationLink.append(wave);
      ripple = wave;
      rippleEffect = wave.animate([
        { transform: 'translate(-50%, -50%) scale(0)', opacity: 1 },
        { transform: 'translate(-50%, -50%) scale(0.65)', opacity: 0.85, offset: 0.45 },
        { transform: 'translate(-50%, -50%) scale(1)', opacity: 0 }
      ], { duration: 650, easing: 'ease-out' });
      await rippleEffect.finished.then(() => wave.remove(), () => wave.remove());
    }
    destinationEffect?.cancel();

    if (currentActivation !== activation) return;
    if (window.location.hash !== '#contacto') window.history.pushState(null, '', '#contacto');
    contactTitle.closest('section').scrollIntoView({
      behavior: reducedMotion.matches ? 'instant' : 'smooth', block: 'start'
    });
    if (!reducedMotion.matches) {
      const section = contactTitle.closest('section');
      const margin = parseFloat(getComputedStyle(section).scrollMarginTop) || 0;
      const target = Math.max(0, Math.min(
        window.scrollY + section.getBoundingClientRect().top - margin,
        document.documentElement.scrollHeight - window.innerHeight
      ));
      const arrived = await new Promise(resolve => {
        const started = performance.now();
        function checkArrival(now) {
          if (currentActivation !== activation) return resolve(false);
          if (reducedMotion.matches) {
            section.scrollIntoView({ behavior: 'instant', block: 'start' });
            return resolve(true);
          }
          if (Math.abs(window.scrollY - target) <= 2) return resolve(true);
          if (now - started > 2500) return resolve(false);
          requestAnimationFrame(checkArrival);
        }
        requestAnimationFrame(checkArrival);
      });
      if (!arrived) return;
    }
    if (currentActivation !== activation) return;
    contactTitle.focus({ preventScroll: true });

    if (!reducedMotion.matches && typeof contactContent.animate === 'function') {
      const restingShadow = getComputedStyle(contactContent).boxShadow;
      destinationEffect = contactContent.animate([
        { boxShadow: restingShadow },
        { boxShadow: '0 0 0 3px #f0c35b, 0 0 24px 4px rgb(240 195 91 / 45%)', offset: 0.3 },
        { boxShadow: restingShadow }
      ], { duration: 1000, easing: 'ease-out' });
    }
  });

  reducedMotion.addEventListener('change', () => {
    if (reducedMotion.matches) {
      rippleEffect?.cancel();
      ripple?.remove();
      destinationEffect?.cancel();
    }
  });
})();
