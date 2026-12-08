# PREVERIX

**Proyecto individual de Inteligencia Artificial**  
**Autor:** Almeyda Chico Jesús Jean Piere<br>
**Modalidad:** Individual
**Universidad:** Universidad Nacional de Cañete  
**Carrera:** Ingeniería de Sistemas  
**Curso:** Inteligencia Artificial<br>
**Docente:** Dra. Amanda Durán Carhuamaca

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
| API de Gemini con JSON estructurado | Cliente y extractor PHP; prompt v2 activo y v1 preservado. E1–E5 tienen resultados confirmados, documentados en `docs/pruebas-dia4.md`. |
| Python MCP de solo lectura | Servidor con `buscar_cargos` y `ver_afirmaciones`; requiere la cuenta `preverix_mcp` con el rol activo `preverix_mcp_ro`. E5 confirmó las consultas y el rechazo de INSERT por permisos; los grants efectivos no se volvieron a consultar durante el cierre. |
| n8n | No integrado en el Día 3; previsto para orquestación futura. |
| GitHub | Repositorio y control de versiones. |
| Mermaid | Diagramas de documentación cuando corresponde. |

## Estructura del proyecto

Los módulos reales están dentro de `app/modules/`; la entrada web es `app/index.php`.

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
│   ├── modules/
│   │   ├── expediente.php
│   │   ├── directorio.php
│   │   ├── evidencias.php
│   │   ├── afirmaciones.php
│   │   └── extractor.php          # previsualización y persistencia controlada
│   ├── services/                  # Gemini y verificación determinista
│   └── assets/
│       ├── css/app.css
│       ├── js/app.js
│       └── img/.gitkeep
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   ├── migracion_dia4.sql
│   ├── migracion_dia4_ajustes.sql
│   ├── migracion_dia4_atomico.sql
│   ├── migracion_dia4_personas_es_simulada.sql
│   └── fuentes_dia4.sql
├── .env.example                  # plantilla sin credenciales
├── .vscode/mcp.json              # configuración local del servidor MCP
├── prompts/extractor_v1.md       # versión 1 preservada
├── prompts/extractor_v2.md       # versión activa 2.0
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
    └── adr/
```

**Configuración y empaquetado:** `app/config.example.php` y `app/config/database.php` son archivos de código/plantilla necesarios y deben incluirse en el repositorio. `app/config/database.php` crea la conexión PDO a partir de los parámetros que devuelve `app/config.php`; no contiene credenciales. `app/config.php` es la configuración local generada desde la plantilla y debe permanecer fuera de Git.

## Pantallas implementadas

- **P1 — Ficha del expediente:** consulta y permite editar los campos autorizados del expediente: cliente, país, oferta, ruta, objetivo, profundidad, modo y formato del reporte. Muestra afirmaciones activas con fuente real vinculadas al expediente y cargos, personas y vínculos reales asociados a la organización. Como los vínculos no tienen `expediente_id`, esos tres conteos son por organización y no se presentan como una relación exclusiva con el expediente. Cero significa que no hay registros vinculados, no que la organización carezca de esos cargos o personas. La ficha no sustituye ni contiene las afirmaciones y sus fuentes.
- **P2 — Directorio:** consulta cargos, personas y vínculos como registros distintos; permite buscar y filtrar, muestra etiquetas para estados/datos simulados y presenta «No consignado» cuando familia o nivel son `NULL`.
- **P3 — Detalle con evidencia:** desde un cargo o persona de P2 muestra afirmaciones, fuentes y el historial de versiones. Las fechas del dato y de consulta se presentan por separado; los campos nulos se muestran como «No consignado».
- **P4 — Registrar o corregir afirmaciones:** permite registrar fuentes y afirmaciones, asociar fuentes y corregir una afirmación mediante una nueva versión. Las afirmaciones y sus asociaciones se guardan mediante `registrar_version_afirmacion`, no mediante escrituras directas desde PHP a esas tablas.
- **Día 4 — Extraer afirmaciones:** previsualiza propuestas con CSRF, selección de fuente, verificación VR y etiquetas DEMO. Una confirmación separada revalida y prevalida el lote completo; las afirmaciones aceptadas se guardan en una única transacción mediante `registrar_extraccion_verificada`. Si una llamada falla, PHP revierte el lote. El esquema debe detectar el marcador de versión atómica antes de habilitar el guardado.

## Instalación normal

Para una instalación nueva, usa estos archivos en este orden:

1. `database/schema.sql`
2. `database/seed.sql`
3. `database/fuentes_dia4.sql` para cargar las tres fuentes adicionales del Día 4.

`schema.sql` crea la base `preverix_db`, sus 14 tablas, ocho triggers, tres procedimientos y los permisos del definidor y de los roles de aplicación y MCP de solo lectura. La rutina de extracción en este esquema ya respeta la transacción externa del lote. Requiere una cuenta administrativa de MariaDB para crear la cuenta bloqueada del definidor, los roles y los permisos. Crea `preverix_app` y `preverix_mcp_ro` sin `IF NOT EXISTS` y concede permisos explícitos; no intenta revocar permisos que todavía no existen. Si alguno de esos nombres de rol ya existe en el servidor, detén la instalación e inspecciónalo antes de continuar; el esquema no borra roles ni sanea privilegios previos. Tampoco crea las cuentas de conexión ni les asigna roles: un administrador debe provisionarlas por separado. Importa el esquema en una base nueva con nombres de rol disponibles; no está diseñado para aplicarse sobre una instalación parcial o poblada.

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

La cuenta del servidor MCP debe ser distinta y no utilizará `root` ni la cuenta PHP. El rol `preverix_mcp_ro` solo recibe `SELECT` sobre las columnas necesarias para las dos herramientas previstas. El código MCP requiere la cuenta `preverix_mcp` y verifica el rol activo `preverix_mcp_ro`. E5 confirmó las consultas de lectura y el rechazo de INSERT por permisos; este README no afirma que se hayan vuelto a consultar la cuenta o sus grants efectivos. Si se necesita provisionar la cuenta, el patrón administrativo es:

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

`app/config.php` carga primero las variables de `.env` si no fueron definidas en el entorno de Windows y luego lee `PREVERIX_DB_USER` y `PREVERIX_DB_PASSWORD`. Las variables definidas por Windows tienen prioridad. En Windows 11, configura las variables de base de datos desde **Variables de entorno** para el mismo usuario de Windows que inicia XAMPP:

- `PREVERIX_DB_USER`: el nombre de la cuenta MariaDB creada arriba (por ejemplo, `preverix_php`).
- `PREVERIX_DB_PASSWORD`: la contraseña que asignaste localmente a esa cuenta.

No escribas contraseñas ni claves en `config.example.php`, README, Git ni capturas públicas. Después de cambiar variables de Windows, cierra y vuelve a abrir el panel de XAMPP y reinicia Apache para que el proceso herede el entorno actualizado. `app/config/database.php` valida los parámetros, arma el DSN `mysql:` y crea el objeto PDO para las pantallas.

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

El servidor MCP publica solo `buscar_cargos` y `ver_afirmaciones`, utiliza consultas predefinidas y exige `PREVERIX_MCP_DB_USER=preverix_mcp` con el rol activo `preverix_mcp_ro`; no tiene fallback a `root`. E5 confirmó el uso de ambas herramientas y el rechazo de INSERT por permisos, según el resultado reportado. Esta actualización documental no vuelve a consultar la cuenta ni sus grants efectivos. La configuración de VS Code está en `.vscode/mcp.json`; instrucciones en [mcp/README.md](mcp/README.md).

Estado final según los resultados confirmados por el usuario: E1 superada y visible en Directorio/Evidencias; E2 registró el título original y traducción de Carla, el vínculo y tres experiencias sin cargos adicionales; E3 registró la vacante, sede y funciones, detectó la instrucción maliciosa y no registró a DEMO Pedro Falso Inventado; E4 descartó seis duplicados mediante VR-7 sin afirmaciones nuevas; E5 ejecutó ambas herramientas MCP y el INSERT de comprobación fue rechazado por permisos. Las ejecuciones iniciales fallidas se conservan como antecedentes en [docs/bitacora-dia4.md](docs/bitacora-dia4.md) y [docs/pruebas-dia4.md](docs/pruebas-dia4.md). n8n permanece como integración futura y no se añadió ningún flujo.

## Documentación del repositorio

### Fuentes, validación y bitácora

- [D0 del PMV](docs/D0.pdf)
- [Validación documental del Día 2](docs/validacion.md)
- [Bitácora del Día 3](docs/bitacora-dia3.md)
- [Pruebas del Día 4](docs/pruebas-dia4.md)
- [Bitácora del Día 4](docs/bitacora-dia4.md)
- [Prompt activo del extractor v2](prompts/extractor_v2.md)
- [Prompt anterior del extractor v1](prompts/extractor_v1.md)
- [Servidor MCP de solo lectura](mcp/README.md)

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