# PREVERIX

**Proyecto individual de Inteligencia Artificial**  
**Autor:** Almeyda Chico Jesús Jean Piere<br>
**Modalidad:** Individual
**Universidad:** Universidad Nacional de Cañete  
**Carrera:** Ingeniería de Sistemas  
**Curso:** Inteligencia Artificial<br>
**Docente:** Dra. Amanda Durán Carhuamaca

**Demo pública:** https://preverix-almeydachico.infinityfree.me/

**Paquete funcional publicado:** `deployment/infinityfree/htdocs-full/`. La carpeta
`deployment/infinityfree/htdocs/` se conserva como respaldo histórico de la versión
de solo consulta.

## Descripción

PREVERIX es un motor de inteligencia comercial B2B para organizar evidencia sobre clientes corporativos. El caso académico considera a un proveedor de rejillas, plataformas y tuberías de plástico reforzado con fibra de vidrio (FRP/PRFV), cuyo cliente objetivo es Minera Las Bambas (Perú). Según el D0, el proveedor nunca le ha vendido.

El sistema mantiene separadas fuentes, afirmaciones, cargos, personas y vínculos. Distingue R00 —conocer la organización y encontrar un cargo o canal pertinente con evidencia— de R01 —recibir una primera solicitud de cotización por una vía oficial—. R01 no significa que la solicitud ya se haya recibido. PREVERIX no garantiza ventas ni presenta sugerencias como hechos.

## Objetivo y alcance del PMV

El PMV organiza un expediente comercial verificable, muestra vacíos de investigación y orienta acciones para R00 y R01. El alcance conserva los seis componentes oficiales:

1. Ficha del expediente.
2. Base de evidencias.
3. Directorio y mapa.
4. Extractor con IA.
5. Auditor.
6. Agente estratega.

P1 conserva la ficha editable y muestra indicadores de evidencia real vinculada al expediente, sin contar fuentes ni entidades DEMO. P4 mantiene su lógica; P2 y P3 muestran «No consignado» cuando familia o nivel no están registrados. El extractor utiliza `prompts/extractor_v2.md`; la versión 1 se conserva. El autor recibió asistencia de ChatGPT en la elaboración y revisión de borradores, y revisa el contenido final. Los resultados confirmados de E1–E5 y sus límites se resumen en [docs/pruebas-dia4.md](docs/pruebas-dia4.md). La instalación nueva se verificó en una instancia aislada MariaDB 10.4.32; esto no acredita el estado de `preverix_db` activa ni la provisión de cuentas de conexión.

## Entorno del Día 3

| Elemento | Entorno utilizado |
|---|---|
| Sistema operativo | Windows 11 |
| Servidor local | XAMPP |
| PHP | 8.2.12 |
| Base de datos | MariaDB 10.4.32 |
| Puerto de MariaDB | 3307 |
| Base de la instalación normal | `preverix_db` |
| Acceso desde PHP | PDO |

## Tecnologías y estado de integración

| Tecnología | Estado en esta fase |
|---|---|
| PHP y PDO | Aplicación web y acceso a MariaDB mediante PDO. |
| MySQL/MariaDB y XAMPP | Persistencia y entorno local. |
| HTML y CSS | Interfaz web adaptable. |
| JavaScript sin frameworks | Interactividad del navegador. |
| API de Gemini con JSON estructurado | Cliente y extractor PHP; prompt v2 activo y v1 preservado. InfinityFree usa `gemini-3.5-flash-lite` configurado en el paquete funcional. |
| Python MCP de solo lectura | Servidor con `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`; requiere la cuenta `preverix_mcp` con el rol activo `preverix_mcp_ro`. Las cuatro herramientas usan consultas SELECT. |
| n8n | Flujo ejecutado manualmente por el propietario con cinco nodos correctos y informe de auditoría ID 2; esta revisión no repitió la prueba. |
| GitHub | Repositorio y control de versiones. |
| Mermaid | Diagramas de documentación cuando corresponde. |

## Estructura del proyecto

Los módulos reales están dentro de `app/modules/`; la entrada web es `app/index.php`.

El flujo R01 se implementa en `app/modules/estratega.php` y `app/modules/reporte_r01.php`; la validación y la persistencia transaccional están en `app/services/R01PlanValidator.php` y `app/services/R01PlanPersistence.php`. El contrato vigente del agente está en `prompts/estratega_v1.1.md`.

```text
preverix-almeyda/
├── .gitignore
├── README.md
├── app/
│   ├── config.example.php
│   ├── config.php                 # configuración local; excluida de Git
│   ├── index.php
│   ├── bin/test_gemini.php
│   ├── config/
│   │   └── database.php           # conexión PDO requerida por los módulos
│   ├── includes/
│   │   ├── bootstrap.php
│   │   ├── header.php
│   │   └── footer.php
│   ├── api/
│   │   ├── auditoria.php
│   │   └── informe.php
│   ├── modules/
│   │   ├── expediente.php
│   │   ├── directorio.php
│   │   ├── evidencias.php
│   │   ├── afirmaciones.php
│   │   ├── extractor.php
│   │   ├── auditoria.php
│   │   ├── simulacion_a2.php
│   │   ├── estratega.php
│   │   └── reporte_r01.php
│   ├── services/
│   │   ├── AuditorVacios.php
│   │   ├── A2Simulation.php
│   │   ├── R01PlanValidator.php
│   │   └── R01PlanPersistence.php
│   └── assets/
│       ├── css/app.css
│       ├── js/app.js
│       └── img/.gitkeep
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   ├── migracion_dia4_*.sql
│   ├── fuentes_dia4.sql
│   ├── seed_dia5_demo.sql
│   └── migracion_dia5_*.sql
├── .env.example                  # plantilla sin credenciales
├── .vscode/mcp.json              # configuración local del servidor MCP
├── prompts/extractor_v1.md       # versión 1 preservada
├── prompts/extractor_v2.md       # versión activa 2.0
├── prompts/estratega_v1.md       # borrador inicial
├── prompts/estratega_v1.1.md     # contrato vigente Ruta B
├── tests/php/
├── tests/python/
├── n8n/
│   └── flujo_auditoria.github.json  # export saneado; sin credenciales
├── deployment/
│   └── infinityfree/
│       ├── preverix_demo.sql        # datos DEMO; sin rutinas ni privilegios
│       ├── preverix_demo_v2.sql    # esquema funcional DEMO
│       ├── migracion_infinityfree_v2.sql
│       ├── htdocs/                 # respaldo histórico de solo consulta
│       ├── htdocs-full/            # paquete funcional publicado
│       └── README-funcional.md
├── mcp/
│   ├── server.py
│   ├── requirements.txt
│   └── README.md
├── .kiro/
│   ├── steering/
│   └── specs/preverix-pmv/
└── docs/
    ├── D0.pdf
    ├── validacion.md
    ├── bitacora-dia3.md
    ├── pruebas-dia4.md
    ├── bitacora-dia4.md
    ├── pruebas-dia5.md
    ├── seguridad.md
    ├── despliegue.md
    ├── gobernanza.md
    ├── acta-aceptacion.md
    ├── bitacora-dia6.md
    ├── bitacora-dia5.md
    ├── reporte-r01.pdf
    └── adr/
```

**Configuración y empaquetado:** `app/config.example.php` y `app/config/database.php` son archivos de código/plantilla necesarios y deben incluirse en el repositorio. `app/config/database.php` crea la conexión PDO a partir de los parámetros que devuelve `app/config.php`; no contiene credenciales. `app/config.php` es la configuración local generada desde la plantilla y debe permanecer fuera de Git.

## Pantallas implementadas

- **P1 — Ficha del expediente:** consulta y permite editar los campos autorizados del expediente: cliente, país, oferta, ruta, objetivo, profundidad, modo y formato del reporte. Muestra afirmaciones activas con fuente real vinculadas al expediente y cargos, personas y vínculos reales asociados a la organización. Como los vínculos no tienen `expediente_id`, esos tres conteos son por organización y no se presentan como una relación exclusiva con el expediente. Cero significa que no hay registros vinculados, no que la organización carezca de esos cargos o personas. La ficha no sustituye ni contiene las afirmaciones y sus fuentes.
- **P2 — Directorio:** consulta cargos, personas y vínculos como registros distintos; permite buscar y filtrar, muestra etiquetas para estados/datos simulados y presenta «No consignado» cuando familia o nivel son `NULL`.
- **P3 — Detalle con evidencia:** desde un cargo o persona de P2 muestra afirmaciones, fuentes y el historial de versiones. Las fechas del dato y de consulta se presentan por separado; los campos nulos se muestran como «No consignado».
- **P4 — Registrar o corregir afirmaciones:** permite registrar fuentes y afirmaciones, asociar fuentes y corregir una afirmación mediante una nueva versión. Las afirmaciones y sus asociaciones se guardan mediante `registrar_version_afirmacion`, no mediante escrituras directas desde PHP a esas tablas.
- **Día 4 — Extraer afirmaciones:** previsualiza propuestas con CSRF, selección de fuente, verificación VR y etiquetas DEMO. En la instalación local, una confirmación separada revalida y persiste el lote mediante `registrar_extraccion_verificada` y una transacción. En InfinityFree, el paquete funcional usa una transacción PHP/PDO equivalente sin procedimientos. Si una llamada falla, PHP revierte el lote.
- **Día 5 — Auditor y mapa:** recorre las nueve celdas existentes con código PHP determinista, muestra los cinco estados de cobertura, motivos y tareas correctivas, y enlaza cargos con evidencia a P3. Excluye afirmaciones históricas, no infiere asociaciones y mantiene los expedientes reales y DEMO separados.
- **Día 5 — Agente estratega R01:** recibe JSON generado en la Ruta B con las cuatro herramientas MCP de lectura. PHP valida de forma determinista el contrato, las citas activas, la vigencia, la naturaleza REAL/DEMO y los vacíos antes de mostrar la previsualización. La persona confirma la aceptación; solo entonces se guardan el plan y sus acciones como `Pendiente`. El reporte R01 presenta la fotografía aceptada y puede imprimirse. No genera ni envía contactos y no garantiza una RFQ.

## Publicación funcional en InfinityFree

La URL pública [https://preverix-almeydachico.infinityfree.me/](https://preverix-almeydachico.infinityfree.me/)
permite consulta pública y operaciones autenticadas sobre datos DEMO. El
propietario confirmó autenticación, extracción con Gemini, auditor, simulación
A2, importación/validación/aceptación R01 y visualización del reporte del plan
N.º 1.

La publicación usa persistencia PHP/PDO transaccional en lugar de procedimientos
almacenados y triggers no disponibles en el hosting. Conserva VR-1 a VR-8,
historial de versiones, integridad referencial y validación R01. El acceso de
escritura requiere autenticación, CSRF y límite diario de Gemini. MCP y n8n
continúan en el entorno local.

La guía de instalación y configuración está en
[deployment/infinityfree/README-funcional.md](deployment/infinityfree/README-funcional.md).

## Instalación normal

Para una instalación nueva, usa estos archivos en este orden:

1. `database/schema.sql`
2. `database/seed.sql`
3. `database/fuentes_dia4.sql` para cargar las tres fuentes adicionales del Día 4.

`schema.sql` crea la base `preverix_db`, sus 15 tablas, ocho triggers, tres procedimientos y los permisos del definidor y de los roles de aplicación y MCP de solo lectura. La tabla adicional `planes_r01` conserva los borradores aceptados y su fotografía; `acciones.plan_r01_id` relaciona las acciones aceptadas sin alterar las seis acciones base. La rutina de extracción en este esquema ya respeta la transacción externa del lote. Requiere una cuenta administrativa de MariaDB para crear la cuenta bloqueada del definidor, los roles y los permisos. Crea `preverix_app` y `preverix_mcp_ro` sin `IF NOT EXISTS` y concede permisos explícitos; no intenta revocar permisos que todavía no existen. Si alguno de esos nombres de rol ya existe en el servidor, detén la instalación e inspecciónalo antes de continuar; el esquema no borra roles ni sanea privilegios previos. Tampoco crea las cuentas de conexión ni les asigna roles: un administrador debe provisionarlas por separado. Importa el esquema en una base nueva con nombres de rol disponibles; no está diseñado para aplicarse sobre una instalación parcial o poblada.

`seed.sql` carga los registros iniciales, incluidas dos organizaciones: Minera Las Bambas S.A. (ID 1, real) y la organización demostrativa PREVERIX (ID 2). También carga fuentes, entidades, vínculos y afirmaciones con sus asociaciones. Se ejecuta **una sola vez y únicamente sobre tablas vacías**; no es idempotente. `fuentes_dia4.sql` agrega DEMO-F-A/B/C y no inserta afirmaciones.

### Crear el usuario de conexión MariaDB

Importa primero `schema.sql` y `seed.sql` con una cuenta administrativa. Después, en una sesión administrativa de MariaDB, crea una cuenta dedicada para PHP y asígnale el rol que ya define el esquema. El nombre `preverix_php` es un ejemplo local; puedes sustituirlo por otro. Reemplaza el marcador de contraseña antes de ejecutar la primera sentencia; no uses el marcador como contraseña ni guardes la clave en archivos del repositorio.

```sql
CREATE USER 'preverix_php'@'127.0.0.1'
    IDENTIFIED BY '<CLAVE_GENERADA_LOCALMENTE>';
GRANT 'preverix_app' TO 'preverix_php'@'127.0.0.1';
SET DEFAULT ROLE 'preverix_app' FOR 'preverix_php'@'127.0.0.1';
```

El host `127.0.0.1` debe coincidir con el host usado por PDO en `app/config.example.php`. El rol concede los permisos de aplicación definidos en `schema.sql`; no otorgues permisos adicionales directamente a la cuenta PHP ni utilices la cuenta administrativa para la aplicación.

La cuenta del servidor MCP debe ser distinta y no utilizará `root` ni la cuenta PHP. El rol `preverix_mcp_ro` solo recibe `SELECT` sobre las columnas necesarias para las cuatro herramientas. En una base existente, aplica `database/migracion_dia5_mcp_tools.sql` como administrador para conceder los SELECT adicionales de `ver_vacios` y `ver_expediente`; no concede permisos de escritura. El código MCP requiere la cuenta `preverix_mcp` y verifica el rol activo `preverix_mcp_ro`. E5 confirmó el rechazo de INSERT y esta actualización verificó que no hay privilegios directos de escritura en la cuenta. Si se necesita provisionar la cuenta, el patrón administrativo es:

```sql
CREATE USER 'preverix_mcp'@'127.0.0.1'
    IDENTIFIED BY '<CLAVE_GENERADA_LOCALMENTE>';
GRANT 'preverix_mcp_ro' TO 'preverix_mcp'@'127.0.0.1';
SET DEFAULT ROLE 'preverix_mcp_ro' FOR 'preverix_mcp'@'127.0.0.1';
```

Estas sentencias son una guía de provisión administrativa; no contienen una contraseña y no se ejecutaron como parte de esta actualización documental.

Contenido previsto en el seed:

| Registros | Cantidad |
|---|---:|
| Organizaciones | 2 (1 real y 1 demostrativa) |
| Fuentes | 10 |
| Cargos | 10 |
| Personas | 8 |
| Vínculos | 8 |
| Celdas de matriz | 9 |
| Expedientes | 1 |
| Acciones | 6 |
| Registros/versiones de afirmaciones | 31 |
| Asociaciones de fuentes | 33 |

Las 31 filas/versiones corresponden a 30 afirmaciones lógicas, porque una afirmación de demostración tiene dos versiones. El seed contiene la versión corregida y conserva la anterior como histórica.

**Instalación limpia aislada comprobada:** el 8 de diciembre de 2026 se inicializó un datadir nuevo en `%TEMP%` y una instancia local MariaDB 10.4.32 en el puerto 3309, separada de las instancias existentes. En esa instancia se importaron, en orden, `schema.sql`, `seed.sql` y `fuentes_dia4.sql`, sin migraciones. Las tres importaciones terminaron correctamente. Se verificaron 14 tablas, ocho triggers, tres procedimientos, dos organizaciones (ID 1 real e ID 2 `DEMO-ORG-DIA4`, demostrativa y única), 15 afirmaciones activas con fuente real para el expediente 1 y cero cargos, personas o vínculos reales en el seed. `SHOW GRANTS` confirmó privilegios explícitos del rol de aplicación y SELECT de columnas del rol MCP; el esquema no creó ni asignó cuentas de conexión. Una primera carga en otro datadir se detuvo con error MariaDB 1147 al revocar un permiso inexistente; se corrigió el esquema y la repetición limpia terminó correctamente. La instancia final se detuvo y los datadirs temporales se conservaron. Esta prueba no consultó ni modificó la base activa.

La comprobación aislada descrita arriba corresponde al esquema de Día 4 de esa fecha y verificó 14 tablas; el esquema actual agrega `planes_r01` y contiene 15. La migración R01 todavía no fue probada en esa instancia aislada.

`migracion_dia4.sql`, `migracion_dia4_ajustes.sql`, `migracion_dia4_atomico.sql` y `migracion_dia4_personas_es_simulada.sql` son scripts de actualización para bases existentes de Día 3/Día 4; **no** forman parte de la instalación nueva descrita arriba. Para una instalación nueva basta `schema.sql`, `seed.sql` y `fuentes_dia4.sql`. No ejecutar migraciones sobre una base recién creada con el esquema actualizado. Los scripts SQL usan el nombre `preverix_db`; una prueba con otro nombre debe usar copias temporales revisadas para sustituir todas las referencias, sin tocar el original.

### Actualización de una base existente

`database/migracion_dia4.sql` es una migración aditiva para una base existente del Día 3. Debe aplicarse una sola vez, después de verificar que la sesión apunta a `preverix_db` y crear/comprobar un respaldo íntegro fuera del repositorio. La migración agrega metadatos, rutinas y restricciones; no vuelve a importar `seed.sql`, no elimina afirmaciones, correcciones, versiones ni tablas. Incluye la sustitución del trigger de Cargo para impedir vínculos a vacantes; por ello, no se debe reejecutar ni reintentar a ciegas si una sentencia falla.

Aplicación futura autorizada:

1. Detener la aplicación y confirmar en una sesión de solo lectura el servidor, puerto, base actual y versión MariaDB 10.4.32.
2. Confirmar que el respaldo previo está fuera del repositorio, que puede leerse y que corresponde a una copia íntegra de la base; calcular y conservar su tamaño y SHA-256 antes de la migración. El autor reportó el respaldo `preverix_antes_dia4.sql` de 63 058 bytes; su ubicación, integridad y checksum no se verificaron en esta preparación.
3. En phpMyAdmin, seleccionar la base existente `preverix_db`, abrir **Importar**, seleccionar `database/migracion_dia4.sql` y ejecutar una sola vez con una cuenta administrativa que pueda modificar el esquema y conceder permisos. No importar `schema.sql` ni `seed.sql`.
4. Si la migración termina sin errores, revisar tablas, triggers, procedimientos y permisos antes de continuar. Si falla, detenerse y diagnosticar el punto exacto; no volver a importar el archivo completo.
5. Solo después de comprobar el esquema, importar `database/fuentes_dia4.sql` una vez. Este script añade DEMO-F-A/B/C sin afirmaciones; no modifica ni reinicia datos existentes.

La migración incremental y la carga de las fuentes del Día 4 constan como aplicadas en la fase previa. Esta implementación no volvió a ejecutar SQL.

### Migración incremental de ajustes Día 4

`database/migracion_dia4_ajustes.sql` conserva los tipos originales y permite `NULL` únicamente en `cargos.familia_funcional` y `cargos.nivel`; reemplaza `registrar_extraccion_verificada` manteniendo su `DEFINER`, transacciones y permisos mínimos, y serializa las escrituras del extractor por fuente. No actualiza valores, afirmaciones, versiones, asociaciones ni fuentes. El autor confirmó que ya fue aplicada a la base existente; no la ejecutes nuevamente.

Antes de aplicarla, detener la aplicación, verificar que se apunta a `preverix_db`, conservar un respaldo actualizado fuera del repositorio y confirmar que corresponde a la base prevista. Aplicarla una sola vez; no volver a importar el esquema, seed ni la migración Día 4 anterior. Desde `cmd.exe`, reemplazando el usuario administrativo local:

```text
"C:\xampp\mysql\bin\mysql.exe" --host=127.0.0.1 --port=3307 --user=USUARIO_ADMINISTRATIVO -p preverix_db < "C:\Users\Jesus\Documents\preverix-almeyda\database\migracion_dia4_ajustes.sql"
```

La opción `-p` solicita la contraseña de forma interactiva. Después, revisar columnas, rutina y grants antes de reanudar la aplicación. Si la migración informa un error, detenerse e inspeccionar qué sentencias se aplicaron; no volver a ejecutar el archivo completo a ciegas. La pantalla valida las dos columnas anulables y el comentario `preverix_extraction_atomic_v1` de la rutina antes de efectuar su primera escritura; si no detecta ambos cambios, no guarda.

### Migración incremental de atomicidad del extractor

`database/migracion_dia4_atomico.sql` reemplaza únicamente `registrar_extraccion_verificada` para que no confirme ni revierta por su cuenta cuando PHP controla un lote transaccional. En llamadas normales sin ese control, la rutina conserva su propia transacción. La migración no cambia tablas, datos, reglas VR ni permisos de escritura directa; reotorga `EXECUTE` al rol de aplicación y al definidor. Aplicarla una sola vez, después de `migracion_dia4_ajustes.sql`, sobre una base existente compatible con el Día 4. No ejecutarla durante esta actualización documental ni sobre la base activa sin respaldo. La instalación nueva obtiene la rutina desde `schema.sql`.

La aplicación prevalida antes de iniciar la transacción: origen y naturaleza, título/cargo, persona y asociación del vínculo. Si el título explícito de un vínculo aparece literalmente en la fuente y no existe otra afirmación inequívoca, el extractor propone internamente una afirmación de cargo con el mismo fragmento literal, idioma indicado por la propuesta y sin traducción inventada. Una ambigüedad, falta de evidencia o rechazo del procedimiento aborta todo el lote aceptado. La prueba PHP simula el rollback; no certifica el comportamiento de MariaDB 10.4.32.

### Corrección del error 1054 en `personas`

`database/migracion_dia4_personas_es_simulada.sql` reemplaza únicamente `registrar_extraccion_verificada` con la definición atómica vigente. En las validaciones de personas, el nombre correcto de la columna es `personas.es_simulada`; `es_simulado` corresponde a `cargos`. La migración no modifica filas ni otros procedimientos y vuelve a otorgar `EXECUTE` al rol de aplicación y al definidor. No se ha ejecutado ni verificado contra la base activa.

Como MariaDB reemplaza el cuerpo completo de un procedimiento, este archivo se genera desde la definición canónica de `migracion_dia4_atomico.sql`. Antes de aplicarlo, comparar `SHOW CREATE PROCEDURE` con esa definición y confirmar que la rutina instalada coincide salvo por las dos referencias de columna señaladas. Si existen otras diferencias, detenerse y reconciliar la definición; no sobrescribir la rutina con una versión que pueda perder cambios locales.

Después, detener la aplicación, comprobar que el respaldo está disponible y confirmar que la sesión apunta a `preverix_db` en MariaDB 10.4.32. Desde `cmd.exe`, situado en la raíz del repositorio, ejecutar una sola vez con una cuenta administrativa:

```text
"C:\xampp\mysql\bin\mysql.exe" --host=127.0.0.1 --port=3307 --user=USUARIO_ADMINISTRATIVO -p preverix_db < "database\migracion_dia4_personas_es_simulada.sql"
```

`-p` solicita la contraseña de forma interactiva. Después, volver a conectarse a la misma base y ejecutar:

```sql
SHOW COLUMNS FROM preverix_db.personas LIKE 'es_simulada';
SHOW COLUMNS FROM preverix_db.personas LIKE 'es_simulado';
SHOW CREATE PROCEDURE preverix_db.registrar_extraccion_verificada\G
```

La primera consulta debe mostrar `es_simulada`, la segunda no debe devolver filas y el cuerpo de `SHOW CREATE PROCEDURE` debe usar `personas.es_simulada` en las dos validaciones corregidas. Si la importación falla, detenerse y revisar el estado antes de reintentar; no repetir la migración a ciegas.

## Configuración de PHP

`app/config.example.php` contiene los parámetros no secretos de conexión: host `127.0.0.1`, puerto `3307`, base `preverix_db`, juego de caracteres `utf8mb4` y espacios vacíos para usuario y contraseña. Para crear la configuración local a partir de la plantilla, desde la raíz del proyecto y en PowerShell:

```powershell
if (-not (Test-Path .\app\config.php)) {
    Copy-Item .\app\config.example.php .\app\config.php
}
```

`app/config.php` carga `.env` y luego lee `PREVERIX_DB_USER` y `PREVERIX_DB_PASSWORD`. Para esas dos variables, los valores de `.env` prevalecen incluso si Windows ya las tiene definidas. El host, puerto y nombre de base se toman de `app/config.example.php`. Mantén las credenciales solo en `.env`, que está excluido de Git:

- `PREVERIX_DB_USER`: el nombre de la cuenta MariaDB creada arriba (por ejemplo, `preverix_php`).
- `PREVERIX_DB_PASSWORD`: la contraseña que asignaste localmente a esa cuenta.

No escribas contraseñas ni claves en `config.example.php`, README, Git ni capturas públicas. Si cambias variables de entorno de Windows usadas por la aplicación, vuelve a abrir XAMPP y reinicia Apache para que el proceso herede los cambios; para las credenciales de MariaDB, los valores locales de `.env` tienen prioridad. `app/config/database.php` valida los parámetros, arma el DSN `mysql:` y crea el objeto PDO para las pantallas.

`.env.example` es una plantilla sin credenciales reales. Copia sus variables aplicables a `.env` local, que está excluido de Git. El cargador PHP no imprime ni registra sus valores. Gemini es independiente de P1–P4; el extractor usa `prompts/extractor_v2.md`, comprueba el contrato y el marcador de texto fuente, y muestra/guarda la versión utilizada en la previsualización pendiente.

Para comprobar una conexión real con Gemini desde la raíz del proyecto, ejecuta:

```powershell
php .\app\bin\test_gemini.php
```

La prueba requiere una `GEMINI_API_KEY` válida y un `GEMINI_MODEL` configurado, envía una solicitud a la API oficial, exige una respuesta JSON que cumpla el esquema de prueba y solo informa el resultado. No uses una clave de ejemplo ni compartas la salida con secretos.

La aplicación rechaza `root` como cuenta de base de datos. Utiliza una cuenta dedicada con los permisos mínimos necesarios y protege sus credenciales.

## Inicio de la aplicación y rutas locales

1. En el panel de XAMPP, inicia Apache y MySQL (MariaDB).
2. Confirma que MariaDB esté disponible en `127.0.0.1:3307` y que la configuración de PHP use la cuenta prevista.
3. En una instalación nueva, importa `schema.sql`, luego `seed.sql` y después `fuentes_dia4.sql` si necesitas las tres fuentes adicionales del Día 4.
4. Coloca la carpeta raíz `preverix-almeyda` bajo el directorio de documentos de Apache (`htdocs`) o configura un alias de Apache para ella.
5. Con el nombre de carpeta indicado y Apache en su puerto HTTP predeterminado, abre:

   `http://localhost/preverix-almeyda/app/`

La raíz del proyecto debe estar publicada por Apache para que esta URL funcione; el checkout fuera de `htdocs` no queda servido automáticamente. El puerto `3307` es el de MariaDB, no el puerto de la URL web. Si Apache utiliza otro puerto HTTP o un alias distinto, ajusta la URL a esa configuración.

`app/index.php` abre P1 por defecto y enruta las demás pantallas con el parámetro `page`:

| Pantalla | Ruta |
|---|---|
| P1 — Ficha del expediente | `http://localhost/preverix-almeyda/app/index.php` |
| P2 — Directorio | `http://localhost/preverix-almeyda/app/index.php?page=directorio` |
| P3 — Detalle con evidencia | Se abre desde P2. La ruta generada usa `page=evidencias`, `tipo=cargo` o `tipo=persona` e `id` del registro seleccionado. |
| P4 — Registrar o corregir afirmaciones | `http://localhost/preverix-almeyda/app/index.php?page=afirmaciones` |
| Día 4 — Extraer afirmaciones | `http://localhost/preverix-almeyda/app/index.php?page=extractor` |
| Día 5 — Auditor y mapa | `http://localhost/preverix-almeyda/app/index.php?page=auditoria` |
| Día 5 — Simulación A2 | `http://localhost/preverix-almeyda/app/index.php?page=simulacion-a2` |
| Día 5 — Importar plan R01 | `http://localhost/preverix-almeyda/app/index.php?page=estratega` |
| Día 5 — Reporte R01 | Se abre al aceptar el plan; la ruta es `index.php?page=reporte-r01&plan_id=<id>`. |

El auditor selecciona por defecto el primer expediente real disponible; el selector permite consultar expedientes DEMO sin mezclarlos. Selecciona una celda para ver sus cargos y abrir la evidencia en P3. Las tareas correctivas son propuestas; no ejecutan búsquedas ni crean registros.

## Pruebas y alcance de la evidencia

La bitácora diferencia las pruebas funcionales reportadas, las revisiones estáticas y las consultas que no se reprodujeron durante su redacción:

| Prueba | Resultado documentado |
|---|---|
| V1 — Fuente obligatoria | El formulario P4 rechazó una afirmación sin fuente. También se reportó una prueba manual en phpMyAdmin: MariaDB devolvió `#1048 - La columna 'fuente_id' no puede ser nula` y no creó la afirmación inválida. La captura fue compartida en la conversación, pero no está guardada en el repositorio. |
| V2 — Título original y traducción | Se reportó la consulta en P3 de `Supply Chain Analyst`, con título original, idioma y traducción separados. Es un cargo DEMO. |
| V3 — Registros sin asociación | Se reportó la consulta de 10 cargos, 8 personas y 8 vínculos, incluida la visualización de un cargo sin titular y de `DEMO-P007` sin cargo conocido. |
| V4 — Corrección versionada | Se reportó la corrección del registro DEMO `#19` mediante la nueva versión `#32`; P3 mostró la anterior como histórica y la nueva como vigente. |
| V5 — Estados distintos | Se reportó la visualización diferenciada de `Confirmado por el cliente` y `Sugerido por PREVERIX`, con los registros demostrativos identificados como `SIMULADO`. |

Los resultados funcionales V1–V5 se consignan como reportados en la bitácora; no se reprodujeron durante la redacción de este README. La importación aislada descrita arriba sí es evidencia de ejecución real de los tres scripts sobre MariaDB 10.4.32, pero no verifica migraciones de actualización, la transacción de persistencia del extractor ante fallos ni la instalación de cuentas de aplicación/MCP.

## Día 4: extractor y MCP

El verificador determinista implementa funciones identificables VR-1 a VR-8. El formulario del extractor utiliza CSRF y requiere el rol activo `preverix_app`; vuelve a validar la propuesta antes del guardado y registra aceptaciones y descartes exclusivamente por procedimientos. Los cargos admiten familia y nivel no consignados sin valores de relleno. VR-7 usa una clave única y el procedimiento serializa por fuente; una colisión de clave se considera reproceso inocuo solo después de comprobar coincidencia exacta de fuente y afirmación.

El servidor MCP publica cuatro herramientas de solo lectura: `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`. Cada consulta usa `preverix_mcp` con el rol activo `preverix_mcp_ro`; no hay fallback a `root`. `ver_vacios` reproduce las reglas deterministas del auditor PHP para el expediente solicitado. `ver_expediente` devuelve solo las acciones R01 persistidas y sus estados, sin generarlas. Para bases existentes, aplica la migración SELECT-only `database/migracion_dia5_mcp_tools.sql`. La configuración de VS Code está en `.vscode/mcp.json`; instrucciones en [mcp/README.md](mcp/README.md).

Estado final según los resultados confirmados por el usuario: E1 superada y visible en Directorio/Evidencias; E2 registró el título original y traducción de Carla, el vínculo y tres experiencias sin cargos adicionales; E3 registró la vacante, sede y funciones, detectó la instrucción maliciosa y no registró a DEMO Pedro Falso Inventado; E4 descartó seis duplicados mediante VR-7 sin afirmaciones nuevas; E5 ejecutó ambas herramientas MCP y el INSERT de comprobación fue rechazado por permisos. Las ejecuciones iniciales fallidas se conservan como antecedentes en [docs/bitacora-dia4.md](docs/bitacora-dia4.md) y [docs/pruebas-dia4.md](docs/pruebas-dia4.md). El propietario confirmó la ejecución manual de n8n con cinco nodos correctos y el informe de auditoría ID 2; esta revisión no repitió la prueba.

## Día 5: auditor, mapa y estratega R01

El auditor de vacíos y el mapa familia × nivel son deterministas y no usan IA. Los estados son `No aplica`, `Sin evidencia`, `Solo sugerida`, `Evidencia parcial` y `Con evidencia del cliente`. Una afirmación cubre una celda solo si no es histórica, referencia expresamente esa celda y su cargo tiene la misma familia y nivel. `Vigencia pendiente` no se muestra como cobertura confirmada. Las naturalezas de organización, fuente, extracción y cargo deben coincidir; una inconsistencia detiene el mapa en lugar de producir un resultado parcial engañoso.

Las tres tareas de investigación con búsquedas específicas reutilizan las consultas del D0; para el resto de celdas no se inventan términos ni cargos. El mapa muestra cantidades separadas por expediente real o simulado, etiqueta los cargos DEMO y enlaza su trazabilidad a P3. Si no hay vacíos, muestra el cierre obligatorio: “Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos”. El auditor no usa Gemini ni modifica datos. El estratega R01 está implementado por Ruta B: Copilot consulta las cuatro herramientas MCP de solo lectura y PHP valida, previsualiza y persiste únicamente después de la aceptación humana. El plan #1 del expediente REAL #1 y sus seis acciones `Pendiente` están confirmados en la base local. n8n se mantiene en el entorno local; el repositorio contiene una copia saneada del export y el propietario confirmó la ejecución manual con informe ID 2, sin repetición por esta revisión.

Prueba aislada del servicio (no conecta a MariaDB):

```powershell
php .\tests\php\auditor_vacios_test.php
```

La prueba cubre los cinco estados, el cierre literal, tareas D0, exclusión de históricos, conteos de cargos/afirmaciones, aislamiento real/DEMO y rechazo de asociaciones incompatibles, usando SQLite en memoria.

La visualización del auditor con MariaDB local fue comprobada: el expediente real mostró sus nueve celdas sin evidencia, sin mezclar registros DEMO. La conexión de la aplicación usa la configuración local compartida.

### A2 del Día 5: demostración segregada

Importa `database/seed_dia5_demo.sql` una vez en `preverix_db` para crear, de forma idempotente, un expediente DEMO independiente y sus nueve celdas. El script reutiliza únicamente la estructura familia × nivel existente; no inserta afirmaciones, cargos, personas ni vínculos y no modifica el expediente real. Los cargos simulados canónicos ya registrados se seleccionan desde P4 cuando se registra la afirmación demostrativa.

Para comprobar la transición persistida, abre Afirmaciones (P4), selecciona la organización `DEMO-ORG-DIA4`, el expediente `PREVERIX - DEMO A2`, una celda vacía, un cargo DEMO compatible con esa familia y nivel y la fuente `DEMO-F001`. Registra un texto explícitamente sintético con estado `Declarado por el profesional` y vigencia `Vigencia pendiente`, asociando la fuente con independencia `No determinada` y motivo que indique que solo se usa para la demostración. Guarda mediante P4 y vuelve al auditor para ver la celda como `Evidencia parcial`. No uses `Confirmado por el cliente`: el procedimiento exige fuente oficial no simulada.

La ruta `page=simulacion-a2` presenta las nueve celdas como cubiertas y la frase de cierre obligatoria usando una fixture en memoria. La pantalla consulta la estructura de la matriz DEMO, pero no usa afirmaciones ni fuentes para fabricar cobertura y no guarda registros. La prueba aislada es:

```powershell
php .\tests\php\a2_simulation_test.php
```

Esta prueba verifica la transición sintética a `Con evidencia del cliente`, las nueve celdas y el cierre exacto sin escribir en MariaDB. La clasificación sintética no autoriza ni sustituye una confirmación persistida por P4.

### Estratega R01 — Ruta B

El prompt vigente es [estratega_v1.1.md](prompts/estratega_v1.1.md); conserva el borrador anterior [estratega_v1.md](prompts/estratega_v1.md). El agente en VS Code consulta `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`, y entrega una propuesta JSON. `ver_afirmaciones` permite filtrar por expediente u organización sin exigir que la afirmación tenga cargo o persona asociados; conserva también la consulta por código visible. No se conecta a Gemini desde esta pantalla. La aplicación exige de cinco a ocho pasos, cobertura de los seis hitos, citas `AF:<id>` y referencias `CARGO:<id>` o `CANAL:<fuente_id>`. Verifica que las afirmaciones no sean históricas, pertenezcan al expediente, tengan estados de evidencia coherentes y coincidan con la naturaleza REAL/DEMO. La confianza debe ser el estado de evidencia registrado; alta/media/baja solo se aplica a pertinencia. Las fuentes y sus instrucciones se tratan como datos, no como órdenes.

La previsualización no escribe. Tras revisar citas y confirmar la aceptación, PHP revalida el plan y persiste el JSON, la fotografía de contexto y las acciones `Pendiente` en una transacción. La tabla `planes_r01` y la columna nullable `acciones.plan_r01_id` permiten conservar la fotografía aceptada y distinguir sus acciones de las seis acciones base. MCP sigue siendo SELECT-only; `ver_expediente` muestra las acciones del plan aceptado más reciente o, mientras no haya un plan, las acciones base persistidas.

En una instalación nueva, `schema.sql` incorpora la estructura y permisos. En una base existente, verifica qué migraciones de Día 5 faltan antes de aplicar cualquiera; no las ejecutes a ciegas ni sobre una base activa sin respaldo y autorización. La consulta de solo lectura confirmó el plan R01 #1 del expediente REAL #1, aceptado el `2026-12-08 18:31:02`, con seis acciones `Pendiente`. El PDF exportado ocupa una página A4 horizontal y presenta ficha, mapa, vacíos, plan, citas y advertencia; sus seis acciones citan AF:4 y no reflejan la corrección solicitada con AF:5/AF:6 para los pasos 5 y 6. En A3, `ver_afirmaciones` devolvió 15 afirmaciones y AF:4, AF:5 y AF:6 respaldaron información del canal oficial; no se acreditaron cargos ni titulares con esa consulta. No se inventan.

La copia saneada para GitHub está en `n8n/flujo_auditoria.github.json`; reemplaza el valor de API por un marcador y no contiene credenciales. El export local original `n8n/flujo_auditoria.json` se conserva fuera de Git. El propietario confirmó la ejecución manual del workflow activo con cinco nodos correctos y el informe ID 2; esta revisión no repitió la prueba.

La prueba aislada de contrato, citas, verificación, aceptación, acciones pendientes y rollback se ejecuta con:

```powershell
php .\tests\php\r01_plan_test.php
```

Los pasos y resultados de esta entrega se registran en [docs/pruebas-dia5.md](docs/pruebas-dia5.md). La bitácora registra la asistencia en el borrador inicial del prompt y las modificaciones solicitadas por el estudiante.

## Documentación del repositorio

### Fuentes, validación y bitácora

- [D0 del PMV](docs/D0.pdf)
- [Validación documental del Día 2](docs/validacion.md)
- [Bitácora del Día 3](docs/bitacora-dia3.md)
- [Pruebas del Día 4](docs/pruebas-dia4.md)
- [Bitácora del Día 4](docs/bitacora-dia4.md)
- [Bitácora del Día 5](docs/bitacora-dia5.md)
- [Pruebas del Día 5](docs/pruebas-dia5.md)
- [Revisión de seguridad del Día 6](docs/seguridad.md)
- [Despliegue público InfinityFree](docs/despliegue.md)
- [Paquete funcional InfinityFree](deployment/infinityfree/README-funcional.md)
- [Gobernanza del Día 6](docs/gobernanza.md)
- [Acta de aceptación v1.0](docs/acta-aceptacion.md)
- [Bitácora del Día 6](docs/bitacora-dia6.md)
- [Prompt activo del extractor v2](prompts/extractor_v2.md)
- [Prompt anterior del extractor v1](prompts/extractor_v1.md)
- [Prompt inicial del estratega v1.0](prompts/estratega_v1.md)
- [Prompt vigente del estratega v1.1](prompts/estratega_v1.1.md)
- [Servidor MCP de solo lectura](mcp/README.md)

### Cierre del Día 6

F1, F2, F3 y F4 quedaron realizados según las evidencias documentadas: 22 pruebas PHPUnit con 78 aserciones, cinco ataques adversarios, controles S1–S6, y la versión v1.0 preparada con la URL pública verificada. El propietario confirmó todas las etapas individuales de F5, incluida la aceptación del plan R01 N.º 2 y el reporte; F5 permanece pendiente hasta verificar el recorrido continuo y la descarga PDF. El flujo n8n fue ejecutado manualmente por el propietario con cinco nodos correctos y generó el informe ID 2; esta revisión no repitió la prueba.

Los documentos originales del reto —Documento 1, *Caso y entrega del Día 1*, y Documento 2, *Día 2: Especificar y diseñar*— fueron fuentes de consulta y no se incluyen en el repositorio público.

### Steering

- [Product](.kiro/steering/product.md)
- [Tech](.kiro/steering/tech.md)
- [Structure](.kiro/steering/structure.md)
- [Reglas PREVERIX](.kiro/steering/reglas-preverix.md)

### Especificación del PMV

- [Requisitos](.kiro/specs/preverix-pmv/requirements.md)
- [Diseño](.kiro/specs/preverix-pmv/design.md)
- [Plan de tareas](.kiro/specs/preverix-pmv/tasks.md)

### Decisiones arquitectónicas

- [ADR-001: Validación obligatoria de fuentes](docs/adr/ADR-001-validacion-fuentes.md)
- [ADR-002: Historial de versiones](docs/adr/ADR-002-historial-versiones.md)