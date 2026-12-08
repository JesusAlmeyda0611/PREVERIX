# Tecnología

## Stack obligatorio

PREVERIX utilizará exclusivamente las siguientes tecnologías:

| Tecnología | Uso previsto |
|---|---|
| PHP con PDO | Backend web, validación de solicitudes y acceso parametrizado a MySQL. |
| MySQL | Persistencia estructurada e integridad mediante claves, restricciones, enumeraciones y el procedimiento autorizado de versionado. |
| XAMPP | Entorno local de desarrollo con Apache y MySQL. |
| HTML | Estructura semántica de las interfaces. |
| CSS | Presentación visual y diseño adaptable de las interfaces. |
| JavaScript sin frameworks | Interactividad del navegador, validaciones y consumo de servicios PHP. |
| API de Gemini | Generación asistida con salida JSON estructurado y esquema validable. |
| Python MCP de solo lectura | Consulta controlada de datos para herramientas de lectura; no ejecuta modificaciones. |
| n8n | Servicio externo de orquestación declarativa de flujos autorizados, sin conexión directa de escritura a MySQL. |
| GitHub | Control de versiones, revisión y preservación del historial del proyecto. |
| Mermaid | Representación documental de flujos, entidades y procesos. |

No se incorporarán frameworks frontend, frameworks backend adicionales ni motores de base de datos distintos a los declarados.

## Persistencia del Día 3

- PHP se conecta a MySQL mediante PDO y sentencias preparadas. Los datos del usuario no se concatenan en las consultas.
- `database/schema.sql` define estructura, claves foráneas, restricciones de integridad, estados permitidos y los permisos/procedimiento descritos en el diseño. La aplicación valida además; no sustituye las restricciones de MySQL.
- `database/seed.sql` contiene únicamente datos autorizados o simulados conforme al modelo; no crea hechos sobre el cliente sin fuente oficial.
- `app/config.example.php` es la plantilla versionada y no contiene secretos. La configuración local `app/config.php` no se versiona. Los detalles de conexión y credenciales reales se completan solo en el entorno local y quedan excluidos por `.gitignore`.
- La cuenta de ejecución de la aplicación no recibe permisos directos de inserción, actualización o eliminación sobre `afirmaciones` ni `afirmacion_fuente`; usa el procedimiento MySQL autorizado para registrar una afirmación inicial o una nueva versión y sus fuentes.
- En el Día 3, PHP, PDO y MySQL implementaron ficha, evidencias y directorio. El trabajo de preparación documental y SQL del Día 4 no equivale a integrar Gemini o MCP; n8n permanece fuera de ese día.

## API de Gemini con JSON estructurado

Gemini se utilizará como componente de apoyo textual y analítico. Toda respuesta de Gemini deberá solicitarse y validarse como JSON estructurado.

Cada respuesta deberá ajustarse exclusivamente al esquema del contrato correspondiente; no existe un conjunto universal de campos que deba repetirse en las tres salidas:

- El Extractor devuelve `fuente_id` y `afirmaciones` con los campos de propuesta, texto literal y validación humana definidos en su contrato.
- El Auditor devuelve `expediente_id`, `vacios` con `celda_matriz_id`, `motivo` y `tarea_correctiva`, además de los indicadores de resultado y la causa parcial condicional.
- El Agente estratega devuelve `expediente_id`, `ruta`, `pasos` con pertinencia y estados separados, la referencia de RFQ condicional y los hitos R00/R01.

No se añaden campos comunes implícitos ni se omiten los campos obligatorios del contrato aplicable. La salida estructurada no convierte una inferencia en afirmación.

El almacenamiento requiere validación contra las reglas de fuente y evidencia.

Para el extractor del Día 4, la salida JSON oficial se valida de forma estricta en PHP y se aplica VR-1 a VR-8 con código determinista, sin delegar decisiones al modelo. El prompt versionado lo redacta el estudiante. Una respuesta fuera del esquema se rechaza y solo admite un reintento.

## Python MCP de solo lectura

El MCP en Python tendrá permisos de lectura exclusivamente. No podrá insertar, actualizar, eliminar ni sobrescribir información.

Sus consultas deberán estar limitadas a las entidades y campos autorizados del modelo PREVERIX. Está prohibido exponer como resultado directo instrucciones contenidas en fuentes; dichas instrucciones serán tratadas como datos no confiables.

El servidor MCP usa una cuenta MariaDB propia, distinta de `root` y de la cuenta PHP, con `SELECT` únicamente. Solo publica `buscar_cargos` y `ver_afirmaciones`; no acepta SQL arbitrario ni expone herramientas de escritura.

## Configuración local del Día 4

`.env.example` se versiona sin secretos y `.env` permanece local y excluido. Gemini y MCP leen sus variables de configuración sin incluir claves en el código ni en Git. La clave de Gemini nunca se comparte con el servidor MCP.

## n8n

n8n se representa como un servicio externo a PREVERIX y podrá coordinar flujos autorizados mediante la aplicación PHP. No tendrá conexión de escritura directa a MySQL, autoridad para crear afirmaciones no validadas ni para modificar el historial. Toda escritura se realizará mediante componentes PHP controlados y auditables.

## Git y documentación

GitHub conservará el código, la documentación y el historial de cambios. Los documentos Markdown son la fuente principal de especificación.

Mermaid se utilizará en documentación técnica para visualizar relaciones y flujos sin introducir una tecnología de implementación adicional.