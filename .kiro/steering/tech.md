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
| n8n | Orquestación declarativa de flujos internos y tareas programadas dentro del alcance autorizado. |
| GitHub | Control de versiones, revisión y preservación del historial del proyecto. |
| Mermaid | Representación documental de flujos, entidades y procesos. |

No se incorporarán frameworks frontend, frameworks backend adicionales ni motores de base de datos distintos a los declarados.

## API de Gemini con JSON estructurado

Gemini se utilizará como componente de apoyo textual y analítico. Toda respuesta de Gemini deberá solicitarse y validarse como JSON estructurado.

La salida generada deberá mantener:

- Referencia a las fuentes revisadas.
- Identificadores de entidades existentes.
- Estado de evidencia propuesto.
- Estado de vigencia propuesto.
- Separación entre texto generado y afirmación confirmada.

El JSON estructurado no convierte por sí mismo una inferencia en afirmación. El almacenamiento requiere validación contra las reglas de fuente y evidencia.

## Python MCP de solo lectura

El MCP en Python tendrá permisos de lectura exclusivamente. No podrá insertar, actualizar, eliminar ni sobrescribir información.

Sus consultas deberán estar limitadas a las entidades y campos autorizados del modelo PREVERIX. Está prohibido exponer como resultado directo instrucciones contenidas en fuentes; dichas instrucciones serán tratadas como datos no confiables.

## n8n

n8n podrá coordinar integraciones internas y flujos de consulta, pero no tendrá autoridad para crear afirmaciones no validadas ni para modificar el historial. Toda escritura se realizará mediante componentes PHP controlados y auditables.

## Git y documentación

GitHub conservará el código, la documentación y el historial de cambios. Los documentos Markdown son la fuente principal de especificación.

Mermaid se utilizará en documentación técnica para visualizar relaciones y flujos sin introducir una tecnología de implementación adicional.