# Despliegue público de PREVERIX en InfinityFree

**Proyecto:** PREVERIX
**Autor:** Almeyda Chico Jesús Jean Piere
**Fecha:** 9 de diciembre de 2026
**Dominio:** https://preverix-almeydachico.infinityfree.me

> La publicación actual usa `deployment/infinityfree/htdocs-full/`. La carpeta
> `deployment/infinityfree/htdocs/` se conserva como respaldo histórico de la
> versión de solo consulta.

## Estado actual

La versión pública permite:

- consulta pública;
- autenticación para operaciones de escritura;
- P4;
- extractor con Gemini;
- auditor y mapa;
- simulación A2;
- importación, validación y aceptación R01;
- reporte estratégico y PDF;
- edición de la ficha del expediente.

Todas las operaciones usan exclusivamente datos DEMO. MCP y n8n permanecen
locales.

El propietario confirmó autenticación, extracción con Gemini, guardado de
afirmaciones, auditor,
simulación A2, importación/validación/aceptación R01 y visualización del
reporte del plan aceptado N.º 2. El modelo operativo es
`gemini-3.5-flash-lite`.

## Arquitectura adaptada a InfinityFree

InfinityFree no permite usuarios, roles, `GRANT`, `DEFINER`, triggers ni
procedimientos almacenados. El paquete funcional sustituye esas operaciones
mediante PHP, PDO y transacciones:

- versiones de afirmaciones;
- historial y asociaciones de fuentes;
- persistencia de entidades DEMO;
- descarte de extracción;
- aceptación de planes y acciones;
- límite diario de Gemini.

Las reglas VR-1 a VR-8, los ocho invariantes y el validador R01 se conservan.

## Archivos preparados

- Base nueva: `deployment/infinityfree/preverix_demo_v2.sql`.
- Base existente: `deployment/infinityfree/migracion_infinityfree_v2.sql`.
- Paquete web: `deployment/infinityfree/htdocs-full/`.
- Respaldo histórico: `deployment/infinityfree/htdocs/`.
- Guía: `deployment/infinityfree/README-funcional.md`.

El SQL v2 contiene tablas, restricciones y datos DEMO. No contiene usuarios,
roles, `GRANT`, `DEFINER`, triggers, rutinas ni datos reales.

## Instalación

1. Importar `preverix_demo_v2.sql` en una base nueva o
   `migracion_infinityfree_v2.sql` en una base existente.
2. Respaldar el contenido actual de `htdocs/`.
3. Subir el contenido de `htdocs-full/` a `htdocs/`.
4. Crear `app/config.php` desde `app/config.php.example`.
5. Crear `app/config/public.php` desde `app/config/public.php.example`.
6. Configurar la contraseña de la base, el hash bcrypt de autenticación y la
   clave Gemini.
7. Mantener `gemini-3.5-flash-lite` y el límite diario configurado.

No subir `.env`, secretos reales, respaldos ni ZIP.

## Seguridad

- Autenticación para operaciones de escritura.
- CSRF en formularios y cierre de sesión.
- Bloqueo temporal después de cinco intentos fallidos.
- Consulta pública abierta.
- Escritura limitada al expediente DEMO #2.
- Configuraciones privadas excluidas de Git y bloqueadas por HTTP.
- Límite diario de Gemini.
- Persistencia transaccional PHP/PDO.
- corrección del guardado del extractor: aceptadas y descartes se confirman o
  revierten en una sola transacción.
- Sin procedimientos, triggers, roles ni `DEFINER`.

## Verificación realizada

- autenticación funcional;
- extractor con Gemini funcional;
- auditor y mapa funcionales;
- simulación A2 funcional;
- importación, validación y aceptación R01 funcionales;
- reporte del plan aceptado N.º 1 visible;
- reporte del plan aceptado N.º 2 visible;
- modelo `gemini-3.5-flash-lite` operativo;
- 22 pruebas PHPUnit y 78 aserciones aprobadas;
- enlaces documentales válidos;
- `git diff --check` aprobado.

F5 permanece pendiente hasta verificar el recorrido continuo y la descarga PDF.

## Evidencias pendientes

- recorrido continuo de punta a punta;
- descarga PDF verificada;
- repetición independiente de n8n con base aislada.
