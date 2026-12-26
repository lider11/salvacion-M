# SM-AGENT-READY-001 — Descubrimiento para agentes

**Base:** main `ffecab5238083c824b750aaf6a7ba34f9eb7ff62`. Inspección del portal y GitHub: 26/12/2026.

## Resultado de diseño e implementación

| # | Control | Implementación |
|---|---|---|
| 1 | JSON-LD | Bloque estático en el HTML de inicio, sin depender de JavaScript |
| 2 | Entidad | Organization con identificador estable, nombre, descripción, URL, logo, contacto y cobertura |
| 3 | sameAs | Facebook oficial publicado y confirmado en js/social.js; no se atribuyen directorios ni otros perfiles sin confirmación |
| 4 | Tipos | Organization, WebSite, WebPage, OfferCatalog, Offer, Service, ContactPoint, PostalAddress, Country, AboutPage, ContactPage |
| 5 | WebMCP | Tres herramientas de solo lectura registradas con document.modelContext, fallback a navigator.modelContext |
| 6 | Server Card | /.well-known/mcp/server-card.json compatible con el formato solicitado por el auditor (propuesta SEP-1649), endpoint real /mcp, protocolo MCP 2025-11-25 sobre Streamable HTTP con respuestas JSON |
| 7 | llms.txt | Resumen, rutas y recursos para agentes |
| 8 | Markdown | /index.md directo y negociación GET/HEAD del inicio, respetando preferencia explícita HTML y q=0 |
| 9 | Link | Cabecera HTTP Link para llms.txt y alternate Markdown, Vary: Accept para diferenciar las representaciones |
| 10 | Enlaces | /about.html y /contact.html enlazados desde el pie; se conserva política y navegación por secciones |
| 11 | Content Signals | search=yes, ai-input=yes, ai-train=no; disallow de rutas privadas como señal de rastreo, no como control de acceso |
| 12 | Sitemap | URLs indexables con fecha de modificación 2026-12-26. privacidad.html se mantiene enlazada pero no en sitemap porque ya tiene noindex |

No se modifica la política, API V3, CRM, base de datos, consentimiento ni lógica del formulario. El HTML inspeccionado en producción el 26/12/2026 coincide con la rama base y contiene `data-intake-enabled="false"`; también publica una versión de privacidad marcada como propuesta. Esto contradice el antecedente de activación descrito en README; verificar aparte con el responsable. La entrega no cambia esos estados ni los interpreta como autorización.

El MCP remoto no permite argumentos, contiene solo información pública de agent-info.json, limita el cuerpo JSON a 16 KiB, rechaza orígenes web distintos del dominio canónico y no crea registros. No expone formularios ni acciones sobre terceros. Este servidor declara únicamente la versión 2025-11-25 y no anuncia SSE, recursos, prompts ni la revisión MCP 2026-07-28. La ruta de Server Card pedida corresponde a la propuesta anterior; el formato SEP-2127 vigente es una extensión diferente. No se afirma certificación de SEP-2127 ni de la revisión nueva. WebMCP requiere navegador compatible y contexto seguro; no anotar el formulario sensible.

Referencias técnicas:
- https://developer.chrome.com/docs/ai/webmcp/updates (API actual y fallback histórico)
- https://github.com/modelcontextprotocol/modelcontextprotocol/issues/1649 (propuesta original)
- https://github.com/modelcontextprotocol/modelcontextprotocol/blob/main/seps/2127-mcp-server-cards.md (evolución de Server Cards)
- https://modelcontextprotocol.io/specification/2026-07-28/changelog (cambios de versión MCP)
- https://contentsignals.org/ (directivas de uso; son voluntarias y no controles de protección)

## Pruebas

`node tests/agent-ready.cjs` y `node --check js/webmcp.js`: PASS. Validación del grafo, coherencia con JSON público, enlaces, robots, fechas, card, reglas previstas y registro WebMCP con API moderna, histórica y ausente mediante mocks. No se envían datos personales.

PHP CLI, Apache/LiteSpeed y Chromium con WebMCP real no están disponibles en el entorno de edición: lint PHP, negociación HTTP/headers, Server Card online, POST MCP, registro WebMCP en navegador compatible y puntuación del auditor **NO VERIFICADOS**. Las pruebas PHP siguientes deben ejecutarse en Hostinger antes y después de publicar. No confundir implementación en repo con publicación.

## Despliegue selectivo en Hostinger

Desde checkout privado bajo el directorio del dominio (consultar ruta en hPanel), usar solo esta rama revisada; no copiar todo el repositorio ni el index completo a public_html. El instalador añade los cambios gestionados a la portada real y a .htaccess; conserva sus reglas previas, flags y versiones del formulario. Detiene la operación si detecta archivos o un bloque previos distintos de lo esperado. Crea respaldo privado y revierte escrituras si falla una actualización.

Ejemplo (ajustar DOMINIO a la ruta real del alojamiento; confirmar despliegue):

```bash
DOMINIO="$HOME/domains/salvacionm.site"
cd "$DOMINIO/private/salvacion-M" # checkout existente; ajustar nombre
git fetch origin
git switch feat/sm-agent-ready-001
git pull --ff-only origin feat/sm-agent-ready-001
php -l mcp.php
php -l agent-home.php
php -l backend/deploy-agent-ready.php
php -l tests/agent-ready-http.php
php backend/deploy-agent-ready.php --check "$DOMINIO"
# Solo si el plan coincide y los lint terminan sin error:
php backend/deploy-agent-ready.php --apply "$DOMINIO"
php tests/agent-ready-http.php https://salvacionm.site
```

Si la rama no existe localmente: `git switch --track origin/feat/sm-agent-ready-001`. Revisar cambios locales antes de cambiar rama. Preferir un checkout/worktree aislado dentro de private.

La prueba HTTP hace solicitudes públicas y llamadas de lectura a /mcp; no usa la API de solicitudes. Si hay errores 500 o contenido incorrecto, no repetir el instalador: revisar .htaccess, módulos rewrite/headers y LiteSpeed/CDN (en especial Vary), y purgar cache solo si necesario. Usar el respaldo impreso: restaurar de forma selectiva archivos preexistentes con modo original y retirar únicamente los archivos nuevos indicados por manifest.json, verificando que no hayan sido cambiados por terceros desde el despliegue. En ningún caso restaurar configuraciones privadas, base de datos o CRM, que esta entrega no toca.

## Mantenimiento

Modificar conjuntamente agent-info.json, JSON-LD y Markdown cuando cambie el contenido público, y actualizar lastmod solo cuando cambie efectivamente la página. Añadir sameAs adicionales solamente después de confirmar perfiles propios. Si se desea retirar permiso de uso como entrada a IA, cambiar ai-input a no (limitará el objetivo de agentes; los signals no son enforcement).
