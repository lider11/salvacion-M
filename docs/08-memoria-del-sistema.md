# Memoria canónica — Salvación M

## 2026-12-25 — Panel administrativo recuperado y adaptado

Se recuperó el CRM de noviembre con el hash registrado, se adaptó la interfaz y los controles a la tabla de solicitudes V3, se añadieron auditoría de accesos y límites por red/usuario. El CRM no altera ni recrea las solicitudes. Ver `docs/panel-administrativo.md`. Instalación QA y activación separadas.

## 2026-12-25 — Ampliación del formulario inicial (V3)

Daniel solicita recuperar todos los campos originales; misma tabla y aplicación, migración aditiva, autorización separada para detalles opcionales y política 1.1 propuesta. V2 continúa activa hasta QA V3 y aprobación de la nueva política. Véase `docs/formulario-v3.md`. Validaciones y DOM simulado PASS; QA real pendiente.

## 2026-12-25 — Reconciliación GitHub / Hostinger del formulario V2

- Fuente canónica: `main` (base fd45d0d). Se conserva hero, animaciones, estilos, servicios y navegación. Únicamente se sustituye el formulario legado por contacto mínimo (nombre, teléfono, consentimiento), se actualiza la política y se concatena el controlador V2 independiente del legado.
- Hostinger: QA sintética acreditada con 403 sin clave, 422 sin consentimiento, 400 por campos adicionales y HTTP 201 con UUID coincidente con una sola fila MySQL; no repetir la prueba ni migrar esa fila. Base independiente de producción creada y vacía; retención en simulación aprobada. H03 y su tabla histórica preservadas.
- Política 1.0 y activación expresamente aprobadas por el responsable el 25/12/2026. Alojamiento Massachusetts y respaldos Boston (EE. UU.). Responsable optó por no usar 2FA; acceso administrativo por cuenta propia de Hostinger, sin panel público.
- Fuente de despliegue: checkout privado y copia selectiva. No almacenar claves, bases, respaldos ni PII de solicitudes en GitHub. El cron horario se configura mediante hPanel porque SSH no expone crontab. La API permanece bloqueada hasta la activación.
- H03 local se conserva en fixture histórica; la V2 usa únicamente el nuevo endpoint y no reemplaza el endpoint H03. Cambios de las PR históricas no se fusionan automáticamente.
- Pruebas: 11 validaciones JavaScript PASS y prueba DOM simulada PASS (consentimiento, 422, UUID, duplicados). API V2 idéntica a la validada en QA. Playwright no ejecutado por ausencia de binario Chromium en el entorno; PHP nuevo de despliegue/retención requiere lint en Hostinger. Despliegue real pendiente.


## 2026-11-21 — Onda completa antes del desplazamiento

**Cambio:** el botón espera la finalización real de la onda de 650 ms antes de iniciar el desplazamiento, sustituyendo la espera parcial de 180 ms. Conserva cancelación por clic repetido y movimiento reducido. Riesgo: espera intencional de 650 ms con animación habilitada.

**Verificación real:** Chromium confirma onda activa a 300 ms sin llamada de desplazamiento y llamada posterior únicamente después de retirar la onda. `node --check js/main.js` y `git diff --check` correctos. SHA base `ec4f50e0a93f9aa59930080a0aeef990c2c820aa`; cambio local sin commit ni despliegue.

## 2026-11-21 — Corrección de visibilidad de la onda

**Cambio:** onda sobre el fondo y bajo una etiqueta de texto independiente, dorado más intenso, duración de 650 ms y pausa de 180 ms antes del desplazamiento para poder percibirla. Riesgo: breve demora intencional antes de navegar; movimiento reducido la omite.

**Verificación real:** Chromium local muestra onda activa con opacidad 0,958 y capa 1; captura `output/ripple-check.png` revisada con onda visible y texto legible. Al finalizar no quedan ondas y el foco llega a `contacto-titulo`. Sintaxis JS y diff correctos. SHA base `ec4f50e0a93f9aa59930080a0aeef990c2c820aa`; sin commit ni despliegue.

## 2026-11-21 — Onda dorada en el botón de consulta

**Cambio:** onda de luz de 550 ms desde el punto del clic, centrada para activación por teclado y recortada dentro del botón del hero. No retrasa el desplazamiento. Elemento decorativo sin eventos ni exposición a lectores de pantalla; se limpia al terminar, cancelar o repetir clic. Movimiento reducido omite la onda.

**Verificación:** `node --check js/main.js` y `git diff --check` correctos. Resultado visual e interacción en navegador: NO VERIFICADOS. Riesgo acotado a composición visual del botón. SHA base `ec4f50e0a93f9aa59930080a0aeef990c2c820aa`; cambio local sin commit ni despliegue.

## 2026-11-21 — Llegada suave desde Solicitar consulta

**Cambio:** desplazamiento suave nativo sin espera previa del botón ni salto por cambio de hash; al llegar se enfoca el título y se ilumina el borde del formulario durante un segundo. Se conserva su fondo. Clics repetidos invalidan recorridos anteriores; movimiento reducido omite animaciones.

**Verificación:** sintaxis `node --check js/main.js` y `git diff --check` correctos. Interacción y resultado visual en navegador: NO VERIFICADOS. Riesgo: diferencias de duración del scroll nativo entre navegadores; espera acotada a 2,5 segundos y sin resaltado si no llega. SHA base `ec4f50e0a93f9aa59930080a0aeef990c2c820aa`; sin commit ni despliegue.

## 2026-11-21 — Colores continuos en las palabras del hero

**Cambio:** `Orientación` y `salud` comparten una animación CSS infinita de seis segundos entre dorado, turquesa y lila, con retorno suave al dorado. Se conserva color fijo cuando se solicita movimiento reducido.

**Verificación:** `git diff --check` correcto. Prueba Chromium intentada, bloqueada al iniciar por `spawn EPERM`; ciclo en navegador y contraste durante las transiciones: NO VERIFICADOS. Riesgo acotado al estilo del texto. SHA base `ec4f50e0a93f9aa59930080a0aeef990c2c820aa`; cambio local sin commit ni despliegue.

## 2026-11-21 — Retiro del círculo decorativo del hero

**Cambio:** eliminado el pseudoelemento circular del hero en `css/glass.css`, incluidas sus reglas de escritorio y móvil, para evitar su superposición a la imagen inicial. Se conservan las esferas de las demás secciones.

**Verificación:** comprobación estática confirma ausencia del selector del círculo en el hero y conservación de los selectores decorativos restantes; `git diff --check` correcto. Resultado visual en navegador: NO VERIFICADO.

**Riesgos:** cambio decorativo acotado; sin cambios en la transición del hero. SHA base `ec4f50e0a93f9aa59930080a0aeef990c2c820aa`. Cambio local sin commit ni despliegue.

## 2026-11-18 — Efecto de vidrio esmerilado

**Cambio:** capa CSS independiente `css/glass.css`, enlazada desde inicio: paneles translúcidos, desenfoque de fondo, bordes luminosos, sombras, degradados y esferas decorativas. Fondos sólidos de respaldo y preferencia de transparencia reducida. Se conservan los cambios locales previos.

**Verificación:** Chromium local con movimiento reducido, sin desbordamiento horizontal a 320, 375, 768 y 1440 px; `backdrop-filter` calculado de 14 px en tarjetas. Captura completa revisada en `output/glass-desktop.png`; se corrigió el contraste del aviso de privacidad exterior al formulario. `git diff --check` correcto. WCAG integral, otros navegadores y rendimiento en dispositivos reales: NO VERIFICADOS.

**Riesgos:** coste del desenfoque en móviles y diferencias de soporte; fondos de respaldo incluidos. SHA base `ec4f50e0a93f9aa59930080a0aeef990c2c820aa`. Cambios locales sin commit ni despliegue.

## 2026-11-15 — Cobertura ampliada de submit único y bloqueo público

**Revisión:** js/main.js ya tiene un solo submit con fetch JSON; index.html conserva preview y envío oculto/deshabilitado; API sin cambios desde ec4f50e. No se modificó código funcional ni producción.

**Pruebas nuevas:** 34 comprobaciones Chromium aprobadas: submit repetidos durante guardado generan un POST y una fila, errores HTTP, HTML inesperado, red interrumpida y submit forzado en preview sin envío. Evidencia de ID/fila actualizada. Suites API anteriores: 52 SQLite y 55 MySQL, no repetidas en esta ampliación porque la API no cambió.

**Límites:** no hay idempotencia entre reintentos separados; privacidad y staging siguen pendientes para activar público. Informe: docs/informe-verificacion-formulario-local.md. Base ec4f50e; ampliación local sin commit.

## 2026-11-15 — Verificación solicitada Constructor, Crítico y Árbitro

**Alcance:** fases secuenciales en una sesión para esta entrega, sin reactivar G3 global. Se conservaron los cambios locales. Se corrigieron migración DDL MySQL, tipos JSON inesperados, respuesta de bootstrap ausente, lectura acotada de cuerpo y avisos PHP que contaminaban JSON; se bloquearon campos durante envío.

**Pruebas reales:** 52 comprobaciones HTTP/SQLite, 55 HTTP/MySQL 8.0.46 y 28 Chromium aprobadas. MySQL aislado con datos sintéticos, migración repetida, usuario sin DDL y rollback probado por HTTP. ID devuelto y fila SQLite coinciden. PHP lint y sintaxis JS correctos. Evidencias y archivos: `docs/informe-verificacion-formulario-local.md`.

**Resultado:** funcionamiento local acreditado; Hostinger/producción NO VERIFICADOS, sin cambios. Aviso real, activación pública, idempotencia y operación siguen pendientes. SHA base 9f6b345a79e0f9a46e7d3ba6283cb154f132919e; SHA de entrega en historial del informe y cierre de la tarea.

## 2026-11-15 — Formulario funcional en entorno local

**Cambio:** un solo controlador de formulario, envío JSON a la API existente, carga con doble clic bloqueado y confirmación únicamente con 201, ok true e ID válido. Launcher PHP en loopback con SQLite y configuración fuera del webroot; router restringido y consulta CLI de registros. El HTML público conserva vista previa y no se activa producción. Datos exclusivamente ficticios; versión local-ficticio-v1.

**Verificación:** PHP XAMPP 8.2.12 encontrado y ejecutado; 16 pruebas HTTP/SQLite de API aprobadas y 26 comprobaciones Chromium aprobadas, incluyendo ID contra fila real, fallo transaccional sin registro, respuestas inválidas, red interrumpida, archivos internos bloqueados y preview sin envío. Sin overflow a 320, 375, 768 y 1440 px. Captura local revisada. Sintaxis JS y PHP correctas. No es auditoría WCAG integral.

**Operación:** `.\iniciar-local.ps1`, abrir http://127.0.0.1:8088/#contacto. Ver `docs/pruebas-locales.md`. Sin correo ni CRM. La base temporal persiste reinicios pero Windows puede limpiarla. No hay reintento automático ni idempotencia entre envíos separados.

**Riesgos y alcance:** Hostinger/MySQL NO VERIFICADOS; aviso real pendiente; no usar información personal real. SHA base 9f6b345a79e0f9a46e7d3ba6283cb154f132919e. Cambios locales sin commit ni despliegue.

## 2026-11-15 — Retiro expreso de G3 como requisito global

**Decisión del titular:** deshabilitar el Gate G3 por provenir de un SDD que creó obligaciones excesivamente complejas. Se confirma su retiro de la gobernanza vigente de la rama `main`. No exigir siete criterios, `G3_PASS`, estados del gate ni ceremonias SDD como condiciones para terminar tareas.

**Alcance:** se conserva todo el historial anterior de Sites/QA y G3 sin borrar evidencias ni presentar resultados antiguos como vigentes. Los controles efectivos de seguridad, protección de datos, accesibilidad, persistencia y pruebas proporcionales al cambio continúan siendo exigibles. El retiro de G3 no significa que Hostinger, CRM, scheduler o producción estén verificados ni activados.

**Cambios documentales:** `AGENTS.md`, `README.md` y esta memoria. No se modifica código ejecutable ni se realiza despliegue. Verificar coherencia documental y SHA del nuevo commit.

## 2026-11-15 — Consolidación para GitHub

**Cambio:** consolidación del logo, revisión local del formulario, borrador de privacidad y API PHP con guía Hostinger. Se excluyen work/ y capturas temporales. El envío público sigue bloqueado.

**Verificación actual:** node --check en js/main.js y js/social.js, y git diff --check correctos. PHP no disponible en esta sesión: pruebas backend NO VERIFICADAS nuevamente; los resultados anteriores permanecen como históricos. Hostinger y staging NO VERIFICADOS. Sin despliegue.

**Riesgos:** privacidad y retención pendientes; MySQL real y operación pendientes. SHA base: 7d99ffe; SHA de consolidación disponible en el historial Git.

## 2026-11-15 — Finalidad y responsable declarados

**Cambio:** borrador de privacidad 0.2: responsable declarado Salvación M y finalidad limitada al contacto telefónico solicitado. Revisión manual por el responsable del proyecto documentada en la guía de Hostinger. Identificación legal, canal de derechos y reglas de conservación siguen pendientes; no se activan consentimiento ni envío.

**Riesgos:** conservación a criterio personal requiere concretar reglas; teléfono opcional debe revisarse antes de activar llamadas.

**Verificación:** revisión del diff y comprobaciones de contenido; navegador y staging NO VERIFICADOS. SHA base `7d99ffe`; cambios locales sin commit ni despliegue.

## 2026-11-15 — Confirmación y revisión del formulario

**Problema:** la casilla de lectura estaba deshabilitada y el estado de revisión permanecía oculto; la persona no recibía una respuesta visible.

**Corrección:** casilla activa que solo confirma haber consultado el aviso en borrador (no constituye consentimiento); la revisión valida esa confirmación y muestra errores o un resultado informativo. El envío continúa bloqueado y no se transmiten ni guardan datos.

**Verificación:** interacción real en Chromium; errores visibles y foco en resumen; revisión válida visible; Playwright: todos los chequeos UI pasan, axe sin violaciones en Contacto, cero solicitudes POST y sin overflow en los tamaños probados.

## 2026-11-14 — API PHP inicial para Hostinger

**Decisión:** PHP 8.2+ con PDO y MySQL para la API de solicitudes; SQLite solo para desarrollo/pruebas. El frontend permanece en vista previa y no está conectado.

**Implementación:** `api/requests.php`, validación de payload, comprobación de origen, persistencia transaccional, versión de consentimiento obligatoria, consultas preparadas y límite por correo HMAC. Configuración privada y migración fuera del webroot documentadas en `docs/backend-hostinger.md`.

**Verificación:** PHP 8.2.12 local; `php -l` en todos los PHP y 16 pruebas HTTP/SQLite aprobadas. MySQL real de Hostinger y despliegue: NO VERIFICADOS. No se envían ni guardan datos desde el portal todavía.

## 2026-11-14 — Logo de abrazo aportado por el responsable

**Cambio:** imagen PNG original incorporada en `assets/logo-salvacion-m.png`; reemplazo en cabeceras, pie e iconos de pestaña de inicio y privacidad. Contenedores blancos con esquinas redondeadas para conservar contraste y evitar recorte circular.

**Pruebas:** SHA-256 de la copia idéntico al archivo aportado; cinco referencias HTML actualizadas; `git diff --check` correcto. Visualización en navegador y legibilidad del texto dentro del logo a tamaños pequeños: NO VERIFICADO.

**Riesgos:** el texto integrado en el PNG puede resultar pequeño en cabecera y favicon; se conserva el nombre textual de la marca. Sin despliegue. SHA base: `7d99ffe65e4f3c75f10728348c16b804a54d5e26`; cambios locales sin commit.

## 2026-11-14 — Recuperación de la composición visual

**Causa:** la conciliación dejó variantes duplicadas del formulario y secciones HTML básicas sin el marcado y los estilos del diseño trabajado.

**Corrección:** se recuperaron Servicios, Nosotros y Proceso desde el respaldo local; se conservó el hero vigente y un solo formulario de vista previa con seis categorías, envío bloqueado y aviso de privacidad.

**Verificación:** HTML y CSS sin errores de validación; Playwright en 320, 375, 768, 1024 y 1440 px sin overflow; zoom 200 % a 375 px sin overflow global; axe sin violaciones en Contacto. No se desplegó.

## 2026-11-14 — UX formulario P0

**Cambio:** un solo aviso de sistema; CTA primario “Validar datos”; Enviar oculto/deshabilitado; labels con `*` simple; datos y servicios en rejilla 2 columnas; preselección de servicio desde tarjetas; estado oculto hasta interactuar; un solo foco al primer error.

## 2026-11-14 — Retiro de sección Transparencia y alcance

**Cambio:** se elimina `#transparencia` del portal y sus enlaces en nav/pie. Los mensajes de gratuidad y límites siguen en contacto/footer según aplique.

## 2026-11-14 — Servicios en rejilla 2×3 (propuesta A)

**Cambio:** la sección de dificultades deja la columna única; en escritorio/tablet usa 2 columnas × 3 filas; en móvil permanece 1 columna.

**Estado:** solo CSS; sin cambio de copy ni de destinos de enlace.

## 2026-11-14 — Integración de avances locales (Visual Studio)

**Origen:** archivos aportados por el responsable (`index.html`, `privacidad.html`, etc.).

**Se incorporó:** rediseño de servicios/nosotros/proceso, formulario preview-safe (`method="dialog"`, envío deshabilitado, “Revisar campos”), aviso de privacidad ampliado, footer con canales de contacto.

**Se conservó de la línea canónica:** docs simplificados (sin G3/SDD), 6 servicios del ADN, sección, contraste de nav y regla de no fake-success.

**No se incorporó:** `README`/`AGENTS` antiguos con Gauntlet/G3; `package-lock.json` sin `package.json` (tooling pendiente de decisión explícita).

**Estado:** UI enriquecida; envío real pendiente de API.

## 2026-11-11 — Portal: contenido ADN y formulario sin fake-success

**Cambio:** ampliar servicios (6), sección de transparencia, aviso de privacidad borrador (`privacidad.html`) y formulario accesible en `#contacto`.

**Regla de producto:** el envío intenta `POST /api/v1/requests`; si no hay API o no hay identificador, se muestra error claro y no se simula éxito. Consentimiento no preseleccionado.

**Verificación prevista:** `node --check js/main.js`; prueba manual de validación y mensaje de no disponibilidad.

**Estado:** UI de solicitud lista; persistencia pendiente; texto de privacidad sujeto a revisión jurídica; producción sin cambios.

## 2026-11-11 — Unificación de rama y docs (salida del SDD complejo)

**Decisión:** consolidar la línea canónica en `main`. Abandonar el enfoque SDD extenso (especificaciones por módulo, gates globales tipo G3, artefactos de verificación acumulativos) que generó complejidad sin acelerar el producto.

**Qué se conserva del reinicio:**

- Frontend HTML5 / CSS3 / JavaScript Vanilla.
- Backend previsto Node.js LTS + Express (cuando se implemente).
- Retiro de G3 / `G3_PASS` como mandato.
- Método corto: inspeccionar → diseñar → implementar → probar → documentar.
- GitHub solo como fuente e historial; no tocar producción sin autorización.

**Qué no se incorpora ahora:**

- Los tres documentos largos `docs/backend/*` de `reinicio-2026-desde-cero` (quedan históricos en esa rama).
- El rediseño y el andamiaje SDD/Playwright de `trabajo-proceso-001` (revisión futura, sin arrastrar burocracia).

**Cambios en repo:** README, AGENTS, arquitectura y esta memoria alineados al estado real. Se elimina `css/styles.css` huérfano. ADN e identidad dejan de exigir G3.

**Estado:** `LINEA_CANONICA = main`; `SDD_EXTENSO = RETIRADO`; `G3 = RETIRADO`; landing parcial en código; formulario/API/CRM pendientes.

---

## 2026-11-08 — Primera página pública local

**Cambio:** página HTML con estilos responsive, cabecera con logo, navegación móvil en JavaScript Vanilla y hero con imagen aportada por el responsable. Incluye secciones de servicios, presentación, proceso y contacto informativo; no recibe solicitudes.

**Riesgos y alcance:** formulario y persistencia pendientes; la imagen es ilustrativa y no acredita prestación clínica. Sin cambios a producción.

**Verificación:** sintaxis JavaScript comprobada con `node --check js/main.js` (PASS). Recursos locales y destinos de enlaces se verifican antes del commit. Pruebas visuales, interacción en navegador y auditoría WCAG: NOT_RUN. No se acreditan los siete criterios de G3; `G3_PASS = FALSE`.

## 2026-11-08 — Servicios, propuesta 3 (SM-FRONT-SERVICIOS-003)

**Cambio local:** rediseño exclusivo de #servicios con fondo marino, tarjetas blancas apiladas, SVG decorativos y CTA dorado a #contacto. Contacto mantiene el estado informativo del formulario. Sin cambios en JavaScript, CRM ni servicios internos.

**Rama:** trabajo-servicios-opcion-3. **SHA base:** a1f1fafdcb03c33b1f31c6ea40b47bf44ac2702d. Sin commit, push ni despliegue; producción sin modificar.

**Verificación:** pruebas Chromium a 320/375/768/1024/1440 px, teclado, enlaces, contraste calculado, consola, CSS y comparación de estilos externos. Evidencia y matriz en docs/SM-FRONT-SERVICIOS-003.md y output/playwright/. Se corrigieron caracteres dañados durante escritura. Cabecera conserva un error HTML preexistente fuera del alcance. Axe no encontró violaciones confirmadas en servicios, pero dejó contraste incompleto; accesibilidad integral NO_ACREDITADO.

**Estado:** implementación local terminada; G3_PASS = FALSE.

## 2026-11-08 — Consolidación autorizada de rediseños frontend

**Autorización:** el responsable autorizó crear commit y publicar la rama de trabajo en GitHub. Rama de consolidación: trabajo-proceso-001; base a1f1fafdcb03c33b1f31c6ea40b47bf44ac2702d.

**Alcance:** Servicios, Nosotros y Proceso; HTML/CSS, informes SM-FRONT-SERVICIOS-003, SM-FRONT-NOSOTROS-003 y SM-FRONT-PROCESO-001 y evidencias en output/playwright. Los informes describen el estado previo al commit; sus menciones a «sin commit/push» son históricas.

**Verificación:** pruebas y limitaciones detalladas en los informes; revisión final del diff sin errores. No se acredita WCAG integral ni Gate G3. G3_PASS = FALSE. No se despliega ni se modifica main o producción. Archivos locales ajenos excluidos: privacidad.html, work/ y assets/hero-acompanamiento.svg.

**Verificación histórica:** `node --check js/main.js` (PASS). Pruebas visuales/WCAG: NOT_RUN en ese momento.

## 2026-11-02 — Logo vectorial aprobado e incorporado

**Aprobación expresa:** símbolo SVG de arco protector azul, cruz dorada y mano dorada.

**Archivos:** `assets/logo-salvacion-m.svg`, `assets/logo-salvacion-m-monocromo.svg`, `docs/IDENTIDAD-GRAFICA-LOGO.md`.

**Estado:** logo aprobado e integrado en la landing; contraste sobre fondos oscuros sigue sujeto a revisión visual.

## 2026-11-02 — ADN v2.0 e identidad institucional premium

**Decisión:** dirección visual institucional premium (azul marino, blanco, acentos dorados discretos).

**Archivos:** `docs/ADN-MAESTRO-V2.md`, `docs/SISTEMA-DISENO-V2.md`.

**Estado:** documentación de marca vigente como guía; no sustituye implementación ni pruebas.

## 2026-11-02 — Reinicio controlado

**Decisión histórica:** línea limpia en `reinicio-2026-desde-cero` preservando historial de `main`. Motivó el corte con artefactos operativos previos.

**Nota 2026-11-11:** esa rama queda histórica tras la unificación; el trabajo activo vuelve a `main` con proceso simplificado.

## 2026-11-29 — Perfeccionamiento visual y auditoría de lanzamiento SM-WEB-FINAL-2026-001/008

**Rama:** feat/pulido-web-cabecera-20261128. **SHA auditado:** 85c6b654c89d6b9b9798fb39930685eb8ec491a9. PR #23 en borrador.

**Implementación:** siete intervenciones visuales; cabecera, hero, servicios, nosotros, ruta de acompañamiento 05B, formulario y pie. Comparación contra fd45d0d04731e85c883184b55565bfeeb2f483d4: únicamente css/style.css y css/glass.css (447 adiciones, 5 eliminaciones). HTML, JS, logo y API no modificados. 

**Auditoría estática:** HTML conserva noindex y preview-only; privacidad 0.2 contiene campos pendientes. Usuario informa formulario operativo en Hostinger; no se acredita correspondencia con GitHub. HTML local aportado anteriormente referencia WebP y data-servicio ausentes de la rama. Introducción JS espera load sin fallback de error o timeout cuando foto no está completa. API contiene comprobación de origen, validación, consultas preparadas, límite y transacción; no se verificó ejecución real en este ciclo.

**Estado:** siete intervenciones implementadas, auditoría estática iniciada. Pruebas visuales, WCAG, rendimiento, CI, CRM, scheduler, idempotencia, reconciliación Hostinger y publicación NOT_RUN/NO_ACREDITADO. No modificar producción sin autorización. No publicar HTML de preview encima de formulario operativo. G3 no acreditado; existe divergencia entre instrucciones actuales del proyecto y retiro global documentado el 15 de noviembre, pendiente de armonización.

## 2026-11-29 — Preparación de activación del formulario y privacidad 0.3

**Decisión del titular:** ratifica que G3 no se utiliza como mecanismo de aprobación; prevalece la evaluación proporcional de funcionalidades, sin perjuicio de los controles de seguridad, privacidad y autorización de despliegue.

**Datos aportados:** responsable declarado Salvación M; correo para derechos info@salvacionm.com; conservación propuesta 30 días posteriores al cierre, con excepciones legales documentadas. Identificación legal no aportada. Privacidad 0.3 actualizada en c466568cc684d0277927f51852d35d40849d7f6c. No aprobada ni vigente.

**Activación pendiente:** el JS de la rama habilita envío únicamente local; el titular informa que Hostinger ya tiene formulario operativo. No sobrescribir HTML ni JS de Hostinger; recuperar versión desplegada sin secretos y reconciliar antes de activar. Categorías y texto libre podrían revelar datos sensibles: resolver obligatoriedad y autorización específica o minimización antes de uso público. No se programó eliminación automática ni se realizaron POST reales. No se modificó producción.

## 2026-11-29 — Reconciliación de memoria local del 21 y 28 de noviembre

**Fuente:** memoria local aportada por el titular. Se conserva el original fuera del repositorio público. Los resultados siguientes son históricos declarados en dicha memoria, no pruebas repetidas en esta sesión.

**21 de noviembre:** desvanecimiento del hero ampliado a 5200 ms y comentario CSS reparado; Chromium confirmó duración, omisión y movimiento reducido. Preselección de servicios y plantillas de descripción probadas en Chromium, conservando edición del usuario. Retirada del cuadro de disponibilidad y de referencias asociadas, manteniendo bloqueo público. Onda dorada de 650 ms completada antes de desplazamiento, con prueba Chromium. Cambios locales no reconciliados en su totalidad con la rama.

**28 de noviembre — auditoría local:** idempotencia opcional mediante UUID y reserva transaccional, imágenes WebP, mejoras de accesibilidad, protección de rutas y cabeceras. Memoria reporta 61 pruebas SQLite, 64 MySQL aislado, 38 Chromium, 13 rutas y cinco cabeceras Apache aprobadas; preselección y ausencia de desbordamiento en siete anchuras. Axe sin infracciones confirmadas, contraste manual pendiente. Lighthouse performance 66 en última repetición, LCP 2,23 s, CLS 0 y TBT 2209 ms; objetivo de rendimiento incumplido. No se acredita ejecución remota por estas pruebas. Idempotencia entre recargas y concurrencia real pendientes.

**28 de noviembre — CRM:** paquete original recuperado y probado (15/15); endurecimiento posterior y suite 19/19. El titular autorizó instalación controlada; la memoria registra respaldo remoto confirmado y posterior actualización de dos archivos de seguridad, con descarga y comparación de hashes y lint correctos. No se acredita operación HTTP autenticada del CRM ni restauración del respaldo. No se publican detalles internos de seguridad, rutas sensibles ni huellas de archivos desplegados en esta reconciliación pública; se conservan en el original local.

**29 de noviembre:** privacidad 0.5 consolidada en 17528d0edb9cebf376692c8d073808666c6e5239, con identificación nominal del responsable, correo, retención propuesta de 30 días y procedimiento de reclamos local. No vigente ni aprobada. G3 retirado como mecanismo de aprobación. No se modifican HTML principal, JS, API, CRM ni Hostinger. Recepción pública y correspondencia de versiones pendientes de acreditar.

## 2026-11-29 — Preparación de habilitación pública de contacto mínimo

**Implementación:** API y JS con consulta de disponibilidad sin datos personales, interruptores privados desactivados por defecto, coincidencia de versión salvacion-contacto-v1 y marcador explícito de política aprobada. Modalidad pública limita servicio a contacto-general y descripción vacía, exige clave de idempotencia, origen permitido y HTTPS. Pruebas locales conservan categorías y descripción bajo servidor PHP de desarrollo en loopback. El borrador 0.5 no contiene marcador de aprobación. No se modifican Hostinger ni su configuración privada.

**Pendientes antes de activar:** aprobar política ajustada a contacto mínimo y contacto por correo o teléfono, verificar canales, encargados, cookies, retención y CRM (incluido soporte para contacto-general), aplicar migración aditiva tras respaldo, comprobar integración en staging con datos ficticios, fijar versión privada y marcador solo tras aprobación. Revisar compatibilidad de pruebas previas con servidor cli-server y ejecutar suites PHP/Chromium; no se afirma persistencia ni operación remota. G3 retirado.
