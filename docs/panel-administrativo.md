# CRM privado de Salvación M — versión operativa

Fuente recuperada: `SalvacionM_CRM_Staging_v1_20261116.zip`, SHA-256 `831290a613314a6ee6fc6b791a6690ed1ca06a27aece10cd9d7a62c74c39ea8a`. Se conserva la interfaz PHP/HTML/CSS de listado, detalle, filtro, sesión, auditoría y actualización de estado. Se añade resumen por estado y se adapta a la tabla existente `requests_v2` (V3). **No crear otra base ni migrar solicitudes.** Estados coinciden con el procedimiento de retención: nueva, contactada, sin_contrato, contratada, preservar; QA reconoce además qa_sintetica. No hay carga de documentos médicos, borrado manual, exportación ni envío a terceros.

## Estado 25/12/2026

Producción activa y acceso real confirmado por Daniel. El CRM usa la misma tabla `requests_v2` del formulario V3; se agregaron exclusivamente las tablas `crm_audit_v3` y `crm_login_limits_v3`. No se eliminaron registros. No hay enlace público desde la landing; el acceso directo exige la credencial del dispositivo.

- Acceso: https://salvacionm.site/crm/index.php. **Windows Hello (WebAuthn), sin contraseña**. La credencial se registra mediante un enlace de vinculación generado en SSH; no compartir el enlace, capturas de datos ni credenciales.
- Autenticación: verificación local del usuario requerida, desafío de un solo uso, origen HTTPS exacto, firma criptográfica, ID de credencial y contador verificados. El servidor conserva la clave pública, no el PIN ni la biometría. Biblioteca `report-uri/passkeys-php` v2.0.1, commit `f8cddbfe00f9ecff1eebeb6bcae18b111f6bc468`, instalada fuera de `public_html`. El proveedor no recibe solicitudes de clientes.
- Sesión privada Secure/HttpOnly/SameSite Strict, CSRF, regeneración y expiración, límites técnicos, auditoría de acceso/cambios sin PII en logs. Configuración, respaldo y credencial de acceso quedan fuera de GitHub y del directorio público. La conexión PDO comparte la base local de la API; cuenta MySQL exclusiva sería defensa adicional.
- Confirmado en prueba HTTP final: GET anónimo 200, botón Windows Hello, sin campo contraseña ni listado; login legado, registro sin autorización y aserción sin desafío devuelven 403. Pruebas sintéticas aprobadas antes de instalar; acceso con el dispositivo confirmado por el titular.
- Retención: sigue la tarea privada `retencion-v2.php --apply`, cada hora, 90 días activos para solicitudes no contratadas; contadores técnicos 24 horas y auditoría 90 días salvo estados de preservación/contratación. Falta verificar en hPanel una ejecución del cron. No crear una tarea duplicada.

## Despliegue y recuperación

El sitio operativo **no necesita reinstalación**. No ejecutar los instaladores de etapa inicial contra producción activa. Para una reconstrucción deliberada en QA, reproducir la secuencia histórica, conservar bases y configuraciones privadas y conservar los respaldos:

1. Formulario V3: commit `f39a2b0b4c52838ad34b9c842961360618d92ecd`, ver `docs/formulario-v3.md`.
2. CRM de primera etapa (previo a WebAuthn): commit `14c403e6f9dca573c513617a1a0d644f7c15a87a`. Esta revisión contiene los antiguos login/instalador QA compatibles y la corrección del encabezado Referrer-Policy. El instalador `--qa`/`--activate` de esa etapa NO debe ejecutarse usando el índice final sin contraseña; en QA se comprobó acceso anónimo, CSRF, credenciales incorrectas, login, lista, detalle, actualización/restauración ficticia y logout. Migración exclusiva de dos tablas CRM, respaldo privado y activación expresamente aprobada.
3. Acceso Windows Hello: commit `9ece5c4a20b89a99e97a51c8d70a4ed1a59f1eab`. Desde la raíz privada del checkout `sm-crm`, `bash backend/crm-passkey-install.sh` valida la biblioteca y pruebas criptográficas sintéticas antes de aplicar únicamente los archivos del panel. Genera un enlace de vinculación privado, válido 10 minutos. Se registra y se confirma Windows Hello desde el dispositivo personal.
4. Si el equipo debe sustituirse: desde la sesión SSH autorizada y el checkout privado, `php backend/crm-passkey-enroll.php --replace`. No usar sin decisión expresa del titular. Enlace de un uso; la credencial previa se revoca al registrar el reemplazo. No enviar el enlace por chats ni correos.

Los scripts `crm-browser-fix`, `crm-reset-password` y el acceso inicial por contraseña se conservan como antecedentes técnicos; no ejecutarlos en el panel final. Los cambios futuros se preparan en una rama, se prueban en QA y se actualiza `main` tras aprobación. No conectar un despliegue indiscriminado de todo el repositorio a `public_html`.
