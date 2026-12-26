# Auditoría de seguridad e infraestructura — 2026-12-26

## Alcance y método

Revisión de solo lectura de los archivos de la rama `main` y respuestas HTTP públicas del sitio. No se modificó Hostinger ni se ejecutaron operaciones de escritura sobre producción.

- Repositorio: `lider11/salvacion-M`
- Rama base revisada: `main`
- SHA de `main` al iniciar la revisión: `ffecab5238083c824b750aaf6a7ba34f9eb7ff62`
- Sondeo HTTP: `curl -sSI` a portada, CRM y API. La API se consultó con HEAD; su respuesta 405 confirma el método permitido, no valida el procesamiento de solicitudes POST.
- Fecha de observación: 26/12/2026 (America/Bogota).

## Hallazgos públicos

| Superficie/control | Observación | Dictamen |
| --- | --- | --- |
| HTTP de la portada | HTTP responde 301 hacia HTTPS | PASS |
| HTTPS de la portada | HTTPS responde 200 | PASS |
| Portada: CSP | Presente solo con `upgrade-insecure-requests` | NO_ACREDITADO como CSP restrictiva |
| Portada: HSTS | No aparece en la respuesta observada | NO_ACREDITADO |
| Portada: inclusión en marcos | No aparece X-Frame-Options ni frame-ancestors en la respuesta | NO_ACREDITADO |
| Portada: MIME, referrer y permisos | No aparecen X-Content-Type-Options, Referrer-Policy ni Permissions-Policy en la respuesta observada | NO_ACREDITADO |
| CRM: HTTPS | HEAD responde 200 en la ruta examinada | PASS |
| CRM: cabeceras | Respuesta incluye X-Content-Type-Options, Referrer-Policy, X-Frame-Options DENY y una CSP con default-src none y frame-ancestors none | PASS en la respuesta examinada |
| CRM: CSP | También se observó una segunda cabecera CSP con upgrade-insecure-requests | NO_ACREDITADO si ambas políticas duplicadas son intencionales; las políticas se aplican conjuntamente |
| API V3: acceso/método | HEAD responde 405 y anuncia Allow: POST | PASS para rechazo de HEAD; POST no evaluado |
| API V3: cabeceras | X-Content-Type-Options y Referrer-Policy presentes; CSP observada solo con upgrade-insecure-requests | PASS para las dos cabeceras presentes; NO_ACREDITADO para CSP restrictiva, HSTS, framing y Permissions-Policy |

La respuesta del CRM establece cookies de sesión con Secure, HttpOnly y SameSite=Strict. No se registra el valor de ninguna cookie en este informe.

## Revisión de código y documentación

Fuentes revisadas en `main`:

- `README.md` — SHA/blob `af49021f14344f06a5c147337ff35d6abcf43522`
- `AGENTS.md` — SHA/blob `7c7717dddc29cad55820330e7a4d780edf745de7`
- `api/.htaccess` — SHA/blob `a5f91d238a195dd0480ba2ecc79a94b928ee6e97`
- `crm/.htaccess` — SHA/blob `88ca8bffb71d472ea24e332c4a83f22b5d1cf3b8`
- `backend/.htaccess` — SHA/blob `b29145e26f9bfb6361b875c5a189029aa59f3982`
- `docs/panel-administrativo.md` — SHA/blob `237dfd62b448e6036f6ef3f117da5f9b19e3e996`
- `docs/formulario-v3.md` — SHA/blob `877a25de2e60371ee635ca6f749071d0fe1e1360`
- `api/requests-v3.php`, `crm/index.php`, `backend/crm-core.php` y `backend/crm-passkey.php`

La revisión de código muestra controles de validación y cierre por defecto en la API, consultas preparadas según la memoria del backend y validación de sesión/CSRF/rol en el CRM. La documentación describe autenticación WebAuthn con Windows Hello, almacenamiento privado fuera de `public_html`, auditoría administrativa y límites de acceso. Esto acredita diseño/código disponible; no sustituye pruebas negativas en el despliegue actual.

| Control interno | Resultado |
| --- | --- |
| Certificado HTTPS activo | El servicio responde por HTTPS; vigencia/renovación del certificado: NO_ACREDITADO |
| Plan, almacenamiento y consumo del alojamiento | NO_ACREDITADO; requieren hPanel |
| Copias de seguridad | La documentación menciona respaldos privados; estado actual y cobertura: NO_ACREDITADO |
| Restauración desde respaldo | NOT_RUN; no se intentó una restauración |
| Acceso al CRM | La documentación reporta acceso WebAuthn/Windows Hello y prueba del titular; no se repitió una autenticación de operador |
| MFA de la cuenta Hostinger | NO_ACREDITADO |
| Permisos de usuarios en hPanel | NO_ACREDITADO |
| Secretos | El diseño/documentación los ubica fuera de GitHub y del webroot; configuración efectiva actual: NO_ACREDITADO |
| Validación servidor/API | El código contiene validación; pruebas HTTP de POST: NOT_RUN |
| Auditoría administrativa | El código/documentación contempla `crm_audit_v3`; estado/retención efectiva en base de producción: NO_ACREDITADO |
| Dependencias | La documentación fija una versión de la biblioteca passkeys; auditoría actual de vulnerabilidades y dependencias: NOT_RUN |
| Separación QA/producción | Documentada; separación física/credenciales actuales no inspeccionadas en hPanel |
| Integridad del despliegue | NO_ACREDITADO; no se obtuvo SHA del árbol desplegado para compararlo con GitHub |

## Valoración de la propuesta de cabeceras

La rama `main` no tenía un `.htaccess` en la raíz. En esta rama se añadió uno que limita CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy y Permissions-Policy a archivos `.html`; así las rutas PHP del CRM y la API conservan sus políticas propias. HSTS se agrega en el nivel raíz porque no estaba presente en las respuestas observadas. La CSP de las páginas estáticas conserva `upgrade-insecure-requests` y añade `frame-ancestors 'none'`.

La configuración usa HSTS con `max-age=15552000` (seis meses), sin `includeSubDomains` ni `preload`. Esta modificación existe únicamente en la rama de GitHub. Aún no está aplicada ni comprobada en Hostinger; se debe desplegar selectivamente en staging y revisar la portada, privacidad, CRM y API antes de cualquier publicación a producción.

## Verificación posterior al despliegue reportado

El usuario compartió una captura de hPanel que muestra como completado un despliegue real desde la rama `audit/hostinger-security-headers-20261226` al directorio `public_html`. La comprobación HTTP de solo lectura observó el 26/12/2026, alrededor de las 15:24 hora de Colombia:

- `/` y `/privacidad.html`: HTTP 200 y las seis cabeceras previstas por el `.htaccess` (`Strict-Transport-Security`, CSP con `frame-ancestors 'none'`, X-Frame-Options, X-Content-Type-Options, Referrer-Policy y Permissions-Policy).
- `/crm/index.php`: HTTP 200, HSTS presente y las cabeceras propias del CRM conservadas.
- `/api/requests-v3.php`: HEAD responde 405/Allow POST, HSTS presente y cabeceras propias de API conservadas. No se probó POST.

La respuesta observada concuerda con la configuración de la rama y acredita las cabeceras activas en esas rutas. La captura no muestra el SHA del despliegue, por lo que la correspondencia exacta del artefacto desplegado con un commit sigue NO_ACREDITADO. La CSP adicional `upgrade-insecure-requests` que aparece en CRM/API continúa proveniente de otra capa y no se modificó en esta implementación.

## Hallazgo de publicación de archivos del repositorio

Una comprobación HTTP de solo lectura encontró que `/AGENTS.md` y `/README.md` respondían 200 desde la raíz pública. `/backend/config.example.php` respondía 403 por la regla ya existente en backend; la ruta del borrador Ads respondía 404 porque vive en otra rama. La evidencia confirma que el despliegue de la rama de seguridad publica algunos archivos raíz del repositorio. No se inspeccionaron contenidos ni se detectaron secretos en esta comprobación.

Se corrigió `.htaccess` en la rama `audit/hostinger-security-headers-20261226`, commit `6840c4c2c9234620448a3e25dc27920f75613029`. El cambio bloquea Markdown y archivos de desarrollo en la raíz, y las carpetas docs, tests, backend, .github, .impeccable, output, work y .git; conserva las cabeceras públicas y las políticas específicas de API/CRM.

**Aplicación en Hostinger:** el commit de corrección aún no se ha desplegado. Se requiere redistribuir la misma rama desde hPanel y después comprobar que `/AGENTS.md`, `/README.md` y rutas de `/docs/` respondan 403, mientras la portada y los recursos sigan funcionando. Hasta esa comprobación, `ARCHIVOS_INTERNOS_BLOQUEADOS_EN_HOSTINGER=FALSE`.

## Prioridades y terminación

1. Obtener en hPanel el SHA o identificador exacto del despliegue y conciliarlo con el commit de la rama.
2. Confirmar compatibilidad funcional del formulario y CRM en el entorno desplegado; no se hicieron envíos POST de prueba.
3. Desde hPanel, registrar vigencia SSL/plan, almacenamiento, recursos, política MFA, usuarios y último respaldo.
4. Verificar recuperación en un entorno aislado, sin restaurar sobre producción.

**Estado:** las cabeceras públicas implementadas están activas y verificadas por respuesta HTTP en portada, privacidad, CRM y API. Los controles internos permanecen NO_ACREDITADO o NOT_RUN hasta tener evidencia de hPanel y pruebas controladas. No se ejecutaron pruebas funcionales POST.
