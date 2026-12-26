# API PHP para Hostinger

## Estado y alcance

La API inicial de solicitudes está implementada en `api/requests.php`, con utilidades PHP en `backend/` y migraciones MySQL/SQLite. Está probada localmente, pero **no está activada en el formulario público ni desplegada en Hostinger**. El HTML público conserva `data-preview-only="true"`, el envío deshabilitado y el aviso jurídico pendiente.

Actualización local: `iniciar-local.ps1` habilita una copia servida con pruebas ficticias y persistencia SQLite. El HTML público sigue en vista previa y el despliegue Hostinger continúa pendiente. Instrucciones: `docs/pruebas-locales.md`. No subir `serve-local.php`, `local-router.php` ni `local-requests.php` como parte del backend de producción.

La API solo debe recibir solicitudes cuando estén aprobados el aviso de privacidad, la finalidad y retención de datos, el consentimiento y los canales de atención. No usar datos personales reales durante pruebas. No se toca producción desde este trabajo.

## Requisitos

- PHP 8.2 o superior con PDO y `pdo_mysql` habilitado.
- MySQL 8+ (o la versión compatible ofrecida por el plan Hostinger).
- HTTPS activo para el dominio.
- `display_errors=Off`, `display_startup_errors=Off` y `log_errors=On` desde la configuración PHP del alojamiento: los avisos de inicio pueden romper las respuestas JSON antes de ejecutar el endpoint.
- El archivo privado de configuración y las copias de seguridad fuera del directorio web público.

## Estructura sugerida en Hostinger

En el directorio de la cuenta del dominio, fuera de `public_html`:

- `backend/` — `bootstrap.php`, `migrate.php` y migraciones.
- `private/salvacion.php` — configuración y secretos, no subir al repositorio.

Dentro de `public_html`:

- Archivos del portal (`index.html`, `css/`, `js/`, `assets/`, `privacidad.html`).
- `api/requests.php` y `api/.htaccess`.

El endpoint busca primero `backend/bootstrap.php` como carpeta hermana de `public_html`. Para desarrollo local tiene una ruta de respaldo a `backend/` dentro del proyecto. `backend/.htaccess` bloquea el acceso web a los archivos PHP internos si esa carpeta se aloja por error bajo el webroot.

## Preparación de base de datos

1. En hPanel crea una base MySQL y un usuario con contraseña aleatoria.
2. Importa `backend/migrations/mysql.sql` desde phpMyAdmin.
3. Para el usuario runtime, concede solo `SELECT`, `INSERT`, `UPDATE` y `DELETE` sobre las tablas `requests` y `request_rate_limits`. No necesita permisos DDL después de importar.
4. Guarda la configuración a partir de `backend/config.example.php` como `private/salvacion.php`, fuera de `public_html` y del repositorio.
5. Sustituye todos los valores `CAMBIAR_*`. Genera `email_hash_key` con al menos 32 bytes aleatorios; por ejemplo, usando un generador criptográfico confiable. No reutilices contraseñas ni claves del repositorio.
6. Configura `privacy_notice_version` con una versión aprobada, no con el texto de ejemplo. Añade a `allowed_origins` el origen exacto del portal, como `https://dominio-real` (sin ruta ni barra final). Incluye el origen `www` únicamente si se sirve de verdad.

La ruta predeterminada de configuración es `private/salvacion.php`, hermana de `backend/`. Puede indicarse otra ruta mediante `SALVACION_CONFIG`. El endpoint permite configurar `SALVACION_BACKEND_BOOTSTRAP` si Hostinger requiere otra ubicación para el código.

## Endpoint

`POST /api/requests.php`

- Acepta exclusivamente JSON y verifica `Origin` contra una lista exacta; no habilita CORS.
- Valida nombre, correo, teléfono opcional, ciudad opcional, una de las seis categorías y descripción de 20–1000 caracteres.
- Requiere `consentimiento: true` y `privacy_version` exactamente igual a la versión configurada.
- Aplica un límite por correo normalizado (5 por hora por defecto, ajustable hasta 30). La tabla de límites guarda solo HMAC del correo, no el correo ni la IP; las ventanas antiguas se eliminan durante solicitudes aceptadas.
- Usa consultas PDO preparadas y límite de cuerpo JSON de 16 KiB.
- Responde `201` con un identificador solo después de confirmar el commit. No devuelve el contenido personal. Un `201` significa guardado, no aceptación del caso ni garantía de resultado.

No hay panel CRM, autenticación de operador, correo ni borrado/retención automatizados. La conexión del formulario existe únicamente en el entorno local ficticio; la activación pública está pendiente.

## Activación futura del formulario

No se debe quitar `data-preview-only="true"`, habilitar el checkbox ni conectar `fetch()` hasta contar con:

1. aviso y finalidad aprobados jurídicamente;
2. versión de privacidad coordinada entre configuración del servidor y payload;
3. texto de consentimiento aplicable y checkbox funcional, nunca preseleccionado;
4. destino y responsable de tratamiento confirmados;
5. procedimiento de acceso, atención, retención y eliminación de solicitudes;
6. pruebas en staging con información ficticia.

La API no se anuncia como canal disponible antes de completar esos puntos.

## Pruebas locales

Con PHP 8.2+ y extensiones PDO SQLite habilitadas:

- `php -l api/requests.php`
- `php tests/php-api-smoke.php`

El test crea temporalmente un SQLite y un servidor PHP ligado solo a `127.0.0.1`; usa una versión de privacidad ficticia y datos sintéticos, y elimina los archivos temporales al terminar. No requiere instalar paquetes. No prueba la conexión real a MySQL de Hostinger.

`php tests/mysql-local-smoke.php` prueba el mismo endpoint contra una instancia MySQL 8 efímera en loopback, con usuario runtime sin DDL. Busca por defecto el binario instalado en `C:/Program Files/MySQL/MySQL Server 8.0/bin/mysqld.exe`; puede indicarse otro mediante `SALVACION_TEST_MYSQLD`. Crea y elimina su propio datadir temporal, sin usar servicios existentes. Esto no verifica Hostinger. Evidencia actual: `docs/informe-verificacion-formulario-local.md`.

Para preparar manualmente SQLite en desarrollo, crea una configuración privada con `dsn` `sqlite:/ruta/fuera-del-webroot/dev.sqlite` y ejecuta `php backend/migrate.php`.

## Riesgos pendientes

- La aprobación jurídica y la política real de conservación están pendientes; almacenar datos personales antes de eso no está autorizado.
- El proveedor debe confirmar versión/extensiones PHP, MySQL, rutas fuera de `public_html`, backups y permisos del plan contratado.
- Antes de aceptar solicitudes reales se necesita una revisión operativa y de seguridad en un entorno de staging; las pruebas locales no certifican producción ni cumplimiento legal.

## Definiciones del responsable — 2026-11-15

- Responsable declarado: Salvación M; identificación legal y canal para derechos pendientes.
- Finalidad indicada: recolectar información de contacto para llamar a la persona interesada en respuesta a su solicitud.
- Revisión de solicitudes: directamente por el responsable del proyecto; no implica que exista CRM, acceso de operador ni notificaciones.
- Conservación y eliminación: el responsable desea decidirlas personalmente. Falta documentar un criterio de necesidad, plazo o evento de cierre y procedimiento de eliminación; no se interpreta como conservación indefinida aprobada.
- El formulario conserva su vista previa. El teléfono sigue opcional: antes de activar un flujo de llamadas se debe resolver esa coherencia con los campos y la validación.

## 2026-11-29 — Preparación de recepción pública de contacto mínimo

La política candidata 0.6 y los interruptores de recepción se encuentran en la rama de trabajo. No se ha autorizado la entrada en vigor ni el despliegue. Este apartado actualiza las instrucciones anteriores únicamente para la modalidad pública de contacto mínimo.

### Configuración y activación

1. Respaldar el alojamiento y la base de datos; comparar las versiones de los archivos desplegados y la rama. No reemplazar el portal operativo ni el CRM sin comprobar diferencias y preparar reversión.
2. Verificar PHP 8.2+, mbstring, PDO MySQL, HTTPS, secretos fuera del directorio público, origen exacto y defensa contra abuso en el alojamiento.
3. Aplicar la migración aditiva de request_idempotency en staging y verificar los permisos runtime necesarios de SELECT, INSERT, UPDATE y DELETE sobre las tres tablas de solicitudes, idempotencia y límites. No eliminar tablas ni regenerar claves existentes.
4. Mantener public_intake_enabled y public_privacy_approved en false en la configuración privada mientras se revisa la política. Confirmar canales, encargados, ubicaciones, cookies, procedimiento de conservación y eliminación, y compatibilidad del CRM con contacto-general.
5. Solo después de aprobación jurídica expresa, publicar la versión final de privacidad con fecha de vigencia, identificador salvacion-contacto-v1 y marcador meta name="salvacion-approved-privacy" content="salvacion-contacto-v1". Coordinar privacy_notice_version con ese identificador. El marcador no está presente en la candidata 0.6.
6. En staging aislado, habilitar exclusivamente con autorización y datos sintéticos. La consulta GET /api/requests.php?availability=1 devuelve únicamente disponibilidad y versión; POST sin habilitación debe rechazarse. Verificar que el POST público acepta contacto-general y descripción vacía, exige autorización e Idempotency-Key, rechaza categoría sensible y descripción libre, y devuelve 201 con UUID tras commit.
7. Comprobar un envío sintético y su repetición con la misma clave y payload; verificar un solo registro y el mismo UUID en MySQL y en el CRM. No repetir si el resultado es ambiguo antes de consultar la persistencia. Comprobar rechazo de origen ajeno, versión errónea, consentimiento ausente y clave reutilizada con payload distinto. Verificar acceso autorizado al CRM y que no se disparen notificaciones a destinatarios reales.
8. Desactivar inmediatamente public_intake_enabled tras las pruebas. Para producción se requiere autorización expresa, reconciliación de versiones, evidencia de las pruebas y aprobación de la política. Si hay defecto, dejar ambos interruptores en false y restaurar solo los archivos afectados desde el respaldo verificado.

No guardar credenciales, configuración real, registros personales ni capturas de datos en GitHub. No se ejecutaron estas pruebas en Hostinger durante esta intervención.
