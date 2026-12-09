# PREVERIX — paquete funcional para InfinityFree

Este paquete mantiene intacta la versión pública actual en `htdocs/` y añade
una copia independiente en `htdocs-full/`.

## Diferencias respecto a la versión actual

La copia `htdocs-full/` habilita, con autenticación y datos DEMO:

- P4: registro y corrección de afirmaciones.
- Extractor con Gemini.
- Importación, validación y aceptación de planes R01.
- Generación de PDF desde la fotografía aceptada.
- Simulación A2.
- Edición de la ficha del expediente.

La consulta pública permanece abierta. Las operaciones de escritura requieren
inicio de sesión, CSRF y una contraseña configurada por el propietario.

## Archivos preparados

SQL:

- `deployment/infinityfree/preverix_demo_v2.sql`: esquema y datos DEMO para una
  base nueva.
- `deployment/infinityfree/migracion_infinityfree_v2.sql`: agrega únicamente
  la tabla `gemini_usage` a una base ya creada.

Paquete web:

- `deployment/infinityfree/htdocs-full/`

No se deben subir:

- `app/config.php` con una contraseña real.
- `app/config/public.php` con una clave real o hash real.
- `.env`.
- `n8n/flujo_auditoria.json`.
- archivos ZIP, SQL de respaldo o credenciales.

## SQL

### Base nueva

Importar `preverix_demo_v2.sql` en phpMyAdmin dentro de:

`if0_43657642_preverix_demo`

El archivo contiene tablas, restricciones y datos DEMO. No contiene usuarios,
roles, `GRANT`, `DEFINER`, triggers, rutinas ni datos reales.

### Base existente

Si la base ya contiene el esquema DEMO actual, importar únicamente:

`migracion_infinityfree_v2.sql`

Esta migración crea `gemini_usage` para el límite diario de Gemini.

## Archivos que deben subirse

Conservar una copia de seguridad de `htdocs/` en el hosting y subir el contenido
de `htdocs-full/` a `htdocs/`.

Archivos que deben existir en el destino:

| Archivo local | Destino |
|---|---|
| `htdocs-full/index.php` | `htdocs/index.php` |
| `htdocs-full/.htaccess` | `htdocs/.htaccess` |
| `htdocs-full/app/**` | `htdocs/app/**` |

Antes de subir, crear en el hosting:

- `htdocs/app/config.php`, usando `app/config.php.example`.
- `htdocs/app/config/public.php`, usando `app/config/public.php.example`.

No subir los archivos `.example` como configuración activa.

## Configuración segura

1. En `app/config.php`, conservar los datos de host, puerto, base y usuario
   indicados; reemplazar únicamente la contraseña de la base.
2. En `app/config/public.php`, generar un hash bcrypt local:

```powershell
php -r "echo password_hash('CONTRASEÑA_NUEVA', PASSWORD_BCRYPT), PHP_EOL;"
```

3. Pegar el hash generado en `auth.password_hash`.
4. Pegar la clave Gemini nueva en `gemini.api_key`; mantener el modelo
   `gemini-3.5-flash-lite`; no escribirla en el repositorio, exportaciones,
   capturas ni expresiones.
5. Mantener `gemini.daily_limit` en `10` o ajustar el valor según el consumo
   autorizado.

Los archivos `app/config.php` y `app/config/public.php` están bloqueados por
HTTP y excluidos de Git.

## Controles incluidos

- Autenticación para P4, extractor, ficha y estratega R01.
- CSRF en formularios y cierre de sesión.
- Bloqueo temporal tras cinco intentos fallidos.
- Solo datos DEMO y expediente DEMO #2.
- Persistencia PHP con transacciones para versiones, fuentes, cargos, personas,
  vínculos y afirmaciones.
- Verificación VR-1 a VR-8 antes de persistir.
- Validación R01 determinista antes de aceptar.
- Límite diario de Gemini por usuario autenticado.
- PDF generado desde el plan JSON y contexto aceptados.
- Sin procedimientos almacenados, triggers, usuarios, roles ni `DEFINER`.

## Verificación posterior

1. Abrir la raíz y confirmar la ficha DEMO.
2. Iniciar sesión en `index.php?page=login`.
3. Registrar una afirmación DEMO desde P4 y verificar la nueva versión.
4. Ejecutar el extractor con una fuente DEMO y confirmar la previsualización.
5. Importar un plan R01 válido para el expediente DEMO #2 y aceptarlo.
6. Abrir el reporte y descargar el PDF; comprobar que cita los mismos
   `AF:<id>` del plan aceptado.
7. Ejecutar la simulación A2.
8. Editar la ficha DEMO y confirmar la actualización.
9. Comprobar que una solicitud POST sin sesión recibe redirección o rechazo.
10. Comprobar que `app/config.php`, `app/config/public.php`, APIs y módulos
    directos devuelven acceso denegado.

MCP y n8n permanecen locales. La copia segura de n8n no se debe publicar como
workflow activo ni incluir la clave.

## Corrección del guardado del extractor

La corrección de HTTP 500 exige reemplazar únicamente:

| Archivo local | Destino |
|---|---|
| `htdocs-full/app/modules/extractor.php` | `htdocs/app/modules/extractor.php` |
| `htdocs-full/app/services/ExtractionPersistence.php` | `htdocs/app/services/ExtractionPersistence.php` |

No es necesaria ninguna migración SQL. El flujo usa las tablas existentes
`afirmaciones`, `afirmacion_fuente`, `afirmacion_extraccion`,
`descartes_extraccion`, `cargos`, `personas` y `vinculos`.
