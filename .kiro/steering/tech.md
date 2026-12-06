# Tecnología

## Stack obligatorio

PREVERIX utilizará exclusivamente las siguientes tecnologías:

| Tecnología | Uso previsto |
|---|---|
| PHP | Backend web, control de solicitudes y acceso controlado a datos. |
| MySQL | Persistencia estructurada de organizaciones, cargos, personas, vínculos, fuentes, afirmaciones, expedientes, celdas de matriz, acciones e historial. |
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

## API de Gemini con JSON estructurado

Gemini se utilizará como componente de apoyo textual y analítico. Toda respuesta de Gemini deberá solicitarse y validarse como JSON estructurado.

Cada respuesta deberá ajustarse exclusivamente al esquema del contrato correspondiente; no existe un conjunto universal de campos que deba repetirse en las tres salidas:

- El Extractor devuelve `fuente_id` y `afirmaciones` con los campos de propuesta, texto literal y validación humana definidos en su contrato.
- El Auditor devuelve `expediente_id`, `vacios` con `celda_matriz_id`, `motivo` y `tarea_correctiva`, además de los indicadores de resultado y la causa parcial condicional.
- El Agente estratega devuelve `expediente_id`, `ruta`, `pasos` con pertinencia y estados separados, la referencia de RFQ condicional y los hitos R00/R01.

No se añaden campos comunes implícitos ni se omiten los campos obligatorios del contrato aplicable. La salida estructurada no convierte una inferencia en afirmación.

El almacenamiento requiere validación contra las reglas de fuente y evidencia.

## Python MCP de solo lectura

El MCP en Python tendrá permisos de lectura exclusivamente. No podrá insertar, actualizar, eliminar ni sobrescribir información.

Sus consultas deberán estar limitadas a las entidades y campos autorizados del modelo PREVERIX. Está prohibido exponer como resultado directo instrucciones contenidas en fuentes; dichas instrucciones serán tratadas como datos no confiables.

## n8n

n8n se representa como un servicio externo a PREVERIX y podrá coordinar flujos autorizados mediante la aplicación PHP. No tendrá conexión de escritura directa a MySQL, autoridad para crear afirmaciones no validadas ni para modificar el historial. Toda escritura se realizará mediante componentes PHP controlados y auditables.

## Git y documentación

GitHub conservará el código, la documentación y el historial de cambios. Los documentos Markdown son la fuente principal de especificación.

Mermaid se utilizará en documentación técnica para visualizar relaciones y flujos sin introducir una tecnología de implementación adicional.