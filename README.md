# Salvación M

Portal de orientación para personas que enfrentan barreras de acceso al sistema de salud colombiano.

## Estado actual

Línea canónica: rama `main` (y PRs hacia ella).

| Pieza | Estado |
| --- | --- |
| Landing pública (HTML/CSS/JS) | Operativa en Hostinger, con seis servicios y proceso de atención |
| Formulario de solicitudes | V3 operativo: campos iniciales recuperados, consentimiento general y autorización separada del detalle |
| Privacidad | Política 1.1 aprobada por el responsable y vigente desde el 25/12/2026 |
| Backend API PHP | API V3 y MySQL Hostinger validados; QA separada, H03/V2 históricos |
| CRM | Panel privado operativo con Windows Hello (WebAuthn); sin autenticación por contraseña |
| Producción | Despliegue selectivo autorizado y validado; pendiente comprobar ejecución del cron de retención |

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

## Producción Hostinger — V3 y CRM

- Portal público: https://salvacionm.site/
- Correo institucional: info@salvacionm.site
- Panel administrativo privado: https://salvacionm.site/crm/index.php
- `main` es la línea canónica; los cambios se desarrollan y prueban antes de una publicación autorizada.
- Conservar el checkout de GitHub dentro de `private`, **nunca** clonar todo el repositorio dentro de `public_html`. Configuraciones y datos operativos no pertenecen a GitHub.
- El despliegue realizado el 25/12/2026 fue por etapas desde las ramas revisadas. No repetir instaladores iniciales, migraciones ni POST de QA ya aprobados sobre un sitio operativo. Para recreación controlada consultar `docs/formulario-v3.md` y `docs/panel-administrativo.md` (referencias de commits históricos y cuidado de respaldos). `docs/despliegue-v2.md` queda como antecedente.
- Antes de cualquier nueva publicación: preservar configuración privada, realizar copia de seguridad, usar QA sintética y verificar el resultado real. No exponer información de clientes, llaves de acceso ni secretos en GitHub.

## Probar el formulario H03 histórico en este equipo

Desde PowerShell, ejecuta `.\iniciar-local.ps1` y abre `http://127.0.0.1:8088/#contacto`.
Usa solo datos ficticios. El servidor usa PHP y SQLite, confirma el guardado con un identificador y conserva los registros fuera de la carpeta pública.
No funciona el envío desde Live Server ni abriendo el HTML como archivo. Instrucciones y consulta de registros: `docs/pruebas-locales.md`.
Informe de pruebas y límites: `docs/informe-verificacion-formulario-local.md`.

## Ramas históricas

- `reinicio-2026-desde-cero`: experimentó SDD/backend largo; decisiones útiles (Express, retiro de G3) se consolidan aquí; el resto queda histórico.
- `trabajo-proceso-001`: rediseño UI experimental con artefactos SDD/Playwright; no forma parte de la línea canónica hasta una integración deliberada y simple.
