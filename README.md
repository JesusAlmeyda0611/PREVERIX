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

En esta fase están implementadas las pantallas P1–P4 descritas abajo. Las integraciones de IA y automatización permanecen futuras.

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
| API de Gemini con JSON estructurado | No integrada en el Día 3; prevista para fases posteriores. |
| Python MCP de solo lectura | No integrado en el Día 3; previsto para consultas autorizadas sin escrituras. |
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
│   │   └── afirmaciones.php
│   └── assets/
│       ├── css/app.css
│       ├── js/app.js
│       └── img/.gitkeep
├── database/
│   ├── schema.sql
│   └── seed.sql
├── .kiro/
│   ├── steering/
│   └── specs/preverix-pmv/
└── docs/
    ├── D0.pdf
    ├── validacion.md
    ├── bitacora-dia3.md
    └── adr/
```

**Configuración y empaquetado:** `app/config.example.php` y `app/config/database.php` son archivos de código/plantilla necesarios y deben incluirse en el repositorio. `app/config/database.php` crea la conexión PDO a partir de los parámetros que devuelve `app/config.php`; no contiene credenciales. `app/config.php` es la configuración local generada desde la plantilla y debe permanecer fuera de Git.

## Pantallas implementadas

- **P1 — Ficha del expediente:** consulta y permite editar los campos autorizados del expediente: cliente, país, oferta, ruta, objetivo, profundidad, modo y formato del reporte. La ficha no sustituye ni contiene las afirmaciones y sus fuentes.
- **P2 — Directorio:** consulta cargos, personas y vínculos como registros distintos; permite buscar y filtrar, y muestra etiquetas para estados y datos simulados.
- **P3 — Detalle con evidencia:** desde un cargo o persona de P2 muestra afirmaciones, fuentes y el historial de versiones. Las fechas del dato y de consulta se presentan por separado.
- **P4 — Registrar o corregir afirmaciones:** permite registrar fuentes y afirmaciones, asociar fuentes y corregir una afirmación mediante una nueva versión. Las afirmaciones y sus asociaciones se guardan mediante `registrar_version_afirmacion`, no mediante escrituras directas desde PHP a esas tablas.

## Instalación normal

Para una instalación nueva, utiliza **únicamente** estos dos archivos y en este orden:

1. `database/schema.sql`
2. `database/seed.sql`

`schema.sql` crea la base `preverix_db`, sus 12 tablas, cinco triggers, un procedimiento y los permisos del definidor y del rol de aplicación. Requiere una cuenta administrativa de MariaDB para crear la cuenta bloqueada del definidor, el rol y los permisos. El esquema crea el rol `preverix_app`, pero no crea el usuario de conexión ni le asigna ese rol; un administrador debe provisionar la cuenta local y asignarle el rol antes de configurar PHP. Importa el esquema en una base nueva o vacía; no está diseñado para aplicarse sobre una instalación parcial o poblada.

`seed.sql` carga los registros iniciales y llama al procedimiento para crear las afirmaciones y sus asociaciones. Se ejecuta **una sola vez y únicamente sobre tablas vacías**; no es idempotente.

### Crear el usuario de conexión MariaDB

Importa primero `schema.sql` y `seed.sql` con una cuenta administrativa. Después, en una sesión administrativa de MariaDB, crea una cuenta dedicada para PHP y asígnale el rol que ya define el esquema. El nombre `preverix_php` es un ejemplo local; puedes sustituirlo por otro. Reemplaza el marcador de contraseña antes de ejecutar la primera sentencia; no uses el marcador como contraseña ni guardes la clave en archivos del repositorio.

```sql
CREATE USER 'preverix_php'@'127.0.0.1'
    IDENTIFIED BY '<CLAVE_GENERADA_LOCALMENTE>';
GRANT 'preverix_app' TO 'preverix_php'@'127.0.0.1';
SET DEFAULT ROLE 'preverix_app' FOR 'preverix_php'@'127.0.0.1';
```

El host `127.0.0.1` debe coincidir con el host usado por PDO en `app/config.example.php`. El rol concede los permisos de aplicación definidos en `schema.sql`; no otorgues permisos adicionales directamente a la cuenta PHP ni utilices la cuenta administrativa para la aplicación.

Contenido previsto en el seed:

| Registros | Cantidad |
|---|---:|
| Organizaciones | 1 |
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

**Instalación limpia:** el autor reporta que se probó en una base independiente llamada `preverix_instalacion_test`. La instalación normal documentada aquí mantiene el nombre `preverix_db`; no se debe cambiar la base de producción para repetir esa prueba.

La carpeta `database/` del repositorio contiene únicamente `schema.sql` y `seed.sql`. Los archivos auxiliares de recuperación no forman parte del paquete ni son necesarios para una instalación nueva.

## Configuración de PHP

`app/config.example.php` contiene los parámetros no secretos de conexión: host `127.0.0.1`, puerto `3307`, base `preverix_db`, juego de caracteres `utf8mb4` y espacios vacíos para usuario y contraseña. Para crear la configuración local a partir de la plantilla, desde la raíz del proyecto y en PowerShell:

```powershell
if (-not (Test-Path .\app\config.php)) {
    Copy-Item .\app\config.example.php .\app\config.php
}
```

`app/config.php` carga la plantilla y lee las variables de entorno `PREVERIX_DB_USER` y `PREVERIX_DB_PASSWORD`. En Windows 11, configúralas desde **Variables de entorno** para el mismo usuario de Windows que inicia XAMPP:

- `PREVERIX_DB_USER`: el nombre de la cuenta MariaDB creada arriba (por ejemplo, `preverix_php`).
- `PREVERIX_DB_PASSWORD`: la contraseña que asignaste localmente a esa cuenta.

No escribas la contraseña en `config.example.php`, README, Git ni capturas públicas. Después de guardar las variables, cierra y vuelve a abrir el panel de XAMPP y reinicia Apache para que el proceso herede el entorno actualizado. `app/config/database.php`, requerido por los cuatro módulos, valida esos parámetros, arma el DSN `mysql:` y crea el objeto PDO.

El `app/config.php` actual tiene una alternativa local a `root` con contraseña vacía si no se definen las variables. No es una configuración recomendada para producción. En producción no utilices `root` sin contraseña; emplea una cuenta dedicada con los permisos mínimos necesarios y protege sus credenciales.

## Inicio de la aplicación y rutas locales

1. En el panel de XAMPP, inicia Apache y MySQL (MariaDB).
2. Confirma que MariaDB esté disponible en `127.0.0.1:3307` y que la configuración de PHP use la cuenta prevista.
3. Importa `schema.sql` y luego `seed.sql` según la sección de instalación.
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

## Pruebas y alcance de la evidencia

La bitácora diferencia las pruebas funcionales reportadas, las revisiones estáticas y las consultas que no se reprodujeron durante su redacción:

| Prueba | Resultado documentado |
|---|---|
| V1 — Fuente obligatoria | El formulario P4 rechazó una afirmación sin fuente. También se reportó una prueba manual en phpMyAdmin: MariaDB devolvió `#1048 - La columna 'fuente_id' no puede ser nula` y no creó la afirmación inválida. La captura fue compartida en la conversación, pero no está guardada en el repositorio. |
| V2 — Título original y traducción | Se reportó la consulta en P3 de `Supply Chain Analyst`, con título original, idioma y traducción separados. Es un cargo DEMO. |
| V3 — Registros sin asociación | Se reportó la consulta de 10 cargos, 8 personas y 8 vínculos, incluida la visualización de un cargo sin titular y de `DEMO-P007` sin cargo conocido. |
| V4 — Corrección versionada | Se reportó la corrección del registro DEMO `#19` mediante la nueva versión `#32`; P3 mostró la anterior como histórica y la nueva como vigente. |
| V5 — Estados distintos | Se reportó la visualización diferenciada de `Confirmado por el cliente` y `Sugerido por PREVERIX`, con los registros demostrativos identificados como `SIMULADO`. |

Los resultados funcionales anteriores se consignan como reportados en la bitácora; no se reprodujeron durante la redacción de este README. El conteo de tablas, triggers, llamadas y asociaciones también puede comprobarse estáticamente en los archivos SQL, pero esa revisión estática no sustituye una importación o consulta a la base. La prueba de instalación limpia en `preverix_instalacion_test` se atribuye al reporte del autor.

## Integraciones futuras

Gemini, Python MCP y n8n no están integrados en esta fase. Sus menciones en el diseño describen trabajo futuro y no implican conexiones activas en la aplicación del Día 3.

## Documentación del repositorio

### Fuentes, validación y bitácora

- [D0 del PMV](docs/D0.pdf)
- [Validación documental del Día 2](docs/validacion.md)
- [Bitácora del Día 3](docs/bitacora-dia3.md)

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