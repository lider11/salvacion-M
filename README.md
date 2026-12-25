# Salvación M

Portal de orientación para personas que enfrentan barreras de acceso al sistema de salud colombiano.

## Estado actual

Línea canónica: rama `main` (y PRs hacia ella).

| Pieza | Estado |
| --- | --- |
| Landing pública (HTML/CSS/JS) | En progreso — hero, 6 servicios interactivos, nosotros, proceso, footer de contacto |
| Formulario de solicitudes | V2: nombre, teléfono y consentimiento expreso. QA Hostinger aprobada; despliegue selectivo pendiente |
| Privacidad | Política 1.0 aprobada por el responsable el 25/12/2026; vigencia al activar producción |
| Backend API PHP | API V2 probada con MySQL Hostinger; H03 conservada como legado de QA |
| CRM | Panel original recuperado y adaptado a V3; pruebas e instalación pendientes |
| Producción | Sin cambios sin autorización expresa |

**Decisión vigente del titular (2026-11-15): G3 y el SDD extenso quedan retirados como puertas globales de aprobación.** Su documentación y las antiguas evidencias QA son antecedentes, no requisitos activos de `main`. Cada entrega se verifica mediante criterios concretos y pruebas pertinentes; se mantienen los controles de seguridad, privacidad, accesibilidad y autorización de despliegue.

## Stack

- Frontend: HTML5, CSS3, JavaScript Vanilla
- Backend: PHP 8.2+ con PDO; API JSON para solicitudes
- Persistencia prevista para Hostinger: MySQL 8+; SQLite se usa en pruebas locales
- GitHub: solo código, documentación e historial — no scheduler ni despliegue operativo

## Cómo trabajar

1. Leer este README y `docs/08-memoria-del-sistema.md`
2. Cambiar una cosa a la vez, probarla, documentar el resultado
3. No afirmar éxito de una solicitud hasta persistirla de verdad
4. No tocar producción sin autorización expresa

Detalle de arquitectura: `docs/arquitectura-inicial.md`.  
Marca y diseño: `docs/ADN-MAESTRO-V2.md`, `docs/SISTEMA-DISENO-V2.md`.
Configuración y despliegue backend: `docs/backend-hostinger.md`.

## Despliegue Hostinger — V2

Usar un checkout de GitHub dentro de `private`, nunca clonar todo el repositorio dentro de `public_html`. El asistente `backend/deploy-v2.php` copia únicamente el sitio público, conserva configuraciones y bases independientes, y requiere confirmación de la tarea de retención. Ver `docs/despliegue-v2.md`.

## Probar el formulario H03 histórico en este equipo

Desde PowerShell, ejecuta `.\iniciar-local.ps1` y abre `http://127.0.0.1:8088/#contacto`.
Usa solo datos ficticios. El servidor usa PHP y SQLite, confirma el guardado con un identificador y conserva los registros fuera de la carpeta pública.
No funciona el envío desde Live Server ni abriendo el HTML como archivo. Instrucciones y consulta de registros: `docs/pruebas-locales.md`.
Informe de pruebas y límites: `docs/informe-verificacion-formulario-local.md`.

## Ramas históricas

- `reinicio-2026-desde-cero`: experimentó SDD/backend largo; decisiones útiles (Express, retiro de G3) se consolidan aquí; el resto queda histórico.
- `trabajo-proceso-001`: rediseño UI experimental con artefactos SDD/Playwright; no forma parte de la línea canónica hasta una integración deliberada y simple.
