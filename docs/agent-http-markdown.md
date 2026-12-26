# Agent HTTP: negociación Markdown y cabeceras Link

## Cambio

- `deploy/agent-ready-home.htaccess`: fragmento Apache/LiteSpeed para integrar, **no reemplaza** el archivo de seguridad de producción.
- `agent-home.txt`: copia pública del contenido canónico de `index.md`, servida como `text/markdown; charset=UTF-8`. La extensión .txt permite conservar el bloqueo existente de archivos Markdown internos; en producción se constató 403 en /index.md y 200 en /llms.txt.
- `index.html`, `llms.txt`, `agent-info.json`: anuncian el nuevo recurso, sin modificar diseño, formulario, API o CRM.
- El servidor selecciona Markdown ante una solicitud explícita de `text/markdown` con calidad no nula para GET/HEAD de / o /index.html. Por política del sitio, una mención explícita aceptable de Markdown se prefiere aunque la cabecera contenga otras alternativas. Sin mención explícita (incluido */*) o con q=0, permanece HTML.
- `Vary: Accept` separa las representaciones de la portada; `Link` anuncia el Markdown alternativo y llms.txt (RFC 8288).
- No se abre el acceso a ningún otro archivo .md ni se cambian reglas de autenticación.

## Publicación selectiva autorizada

Desde el checkout privado actualizado de la rama main, tras respaldo y autorización de publicación:

1. Confirmar que `agent-home.txt` coincide byte a byte con `index.md` (`cmp index.md agent-home.txt`). Si se modifica el Markdown canónico, actualizar ambas copias.
2. Respaldar **fuera del webroot** los archivos públicos `index.html`, `llms.txt`, `agent-info.json` y `.htaccess` existentes. Si ya existe `agent-home.txt`, respaldarlo también. Comparar versiones de los archivos antes de copiarlos; no sobrescribir cambios operativos locales sin reconciliarlos.
3. Copiar solamente los cuatro archivos públicos `agent-home.txt`, `index.html`, `llms.txt` y `agent-info.json` a public_html. No clonar el repositorio en public_html.
4. Integrar manualmente el bloque delimitado por BEGIN/END SALVACION M AGENT HTTP en `public_html/.htaccess`, después de redirecciones HTTPS/canónicas y controles de acceso, antes de reglas catch-all. Conservar todas las reglas y cabeceras de seguridad existentes. Si ya existe el bloque, sustituir **solo** el bloque, no duplicarlo. No quitar bloqueos a archivos .md; no tocar .htaccess de API/CRM.
5. Purgar caché de Hostinger/CDN para la portada, y comprobar que respeta Vary: Accept; si no lo hace, excluir solo la portada de la caché hasta corregirlo.
6. Desde terminal ejecutar `bash deploy/verify-agent-home.sh https://salvacionm.site`. La prueba no crea solicitudes, no accede al CRM y no envía datos personales.
7. Confirmar seguridad habitual de las cabeceras y disponibilidad normal del formulario sin hacer POST real. Si falla HTTP o surge una regresión, restaurar desde respaldo los cuatro archivos públicos y .htaccess afectados; retirar el nuevo archivo solo si no existía antes. Purgar caché y volver a verificar.

## Comprobaciones esperadas

```bash
curl -i -H 'Accept: text/markdown' https://salvacionm.site/
curl -I -H 'Accept: text/html' https://salvacionm.site/
curl -I https://salvacionm.site/agent-home.txt
```

Markdown: HTTP 200, Content-Type: text/markdown; charset=UTF-8, cuerpo comienza por # Salvación M. HTML: HTTP 200, text/html, mismo documento de portada. Ambas representaciones: Vary incluye Accept y Link anuncia las dos rutas. La verificación alterna HTML y Markdown para detectar mezcla de caché. 

## Estado

Producción previa observada: GET/HEAD con Accept text/markdown retornaba text/html, sin Link; /index.md devolvía 403; /llms.txt devolvía 200. Verificación estática de expresiones y alcance en el entorno de desarrollo; Apache/PHP/LiteSpeed no están instalados localmente, de modo que la compatibilidad HTTP real queda pendiente del despliegue selectivo autorizado y las pruebas anteriores. No se cambia directamente producción.
