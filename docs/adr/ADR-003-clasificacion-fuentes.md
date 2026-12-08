# ADR-003: Separar naturaleza y clasificación de evidencia

- **Estado:** Separación y validaciones implementadas en los archivos SQL del Día 4. La aplicación de `migracion_dia4_ajustes.sql` fue reportada por el usuario; no se repitió ni verificó en este cierre. La instalación aislada sigue pendiente.
- **Fecha:** Día 4, sin registrar fecha de calendario.
- **Contexto:** El esquema del Día 3 usa `fuentes.tipo_fuente` para oficial, tercero o simulada, y `fuentes.es_simulada` para la naturaleza de demostración. La clasificación de una fuente no debe depender de que sea real o simulada. El Texto A debe representar una evidencia oficial dentro de la prueba, sin confirmar información real de Minera Las Bambas.

## Decisión

Se conserva `tipo_fuente` y `es_simulada` por compatibilidad con los registros, módulos y triggers del Día 3. Se incorpora `clasificacion_evidencia`, con los valores `Oficial del cliente`, `Declaración del profesional` y `Tercero`, como dimensión independiente para clasificar el tipo de evidencia. La naturaleza se determina por `es_simulada`; las fuentes simuladas conservan `tipo_fuente = 'Simulada'` e identificadores `DEMO-`.

La fuente simulada `DEMO-F-A` puede tener clasificación `Oficial del cliente`. Solo el procedimiento de ingesta del Día 4 puede asignar `Confirmado por el cliente` en este caso y exige que la fuente sea DEMO-, el sujeto y las entidades relacionadas sean simulados y no exista expediente asociado. P1–P4 mantiene la regla anterior: Confirmado por el cliente requiere fuente oficial real. La etiqueta Simulado se muestra junto a todos los resultados de la fuente DEMO.

`afirmacion_extraccion` conserva el literal, idioma, traducción separada, tipo de sujeto, indicadores y clave de idempotencia. Una vacante se conserva como Cargo con `es_vacante = 1`, sin Persona ni Vínculo. `descartes_extraccion` registra fuente, código VR y motivo sin guardar el JSON rechazado.

## Alternativas consideradas

1. Reinterpretar o renombrar `tipo_fuente`: se descarta porque obliga a migrar todos los usos existentes y aumenta el riesgo de regresión en P4.
2. Usar `tipo_fuente` para la clasificación y un booleano nuevo para la simulación: se descarta porque duplica el campo `es_simulada` y no conserva semántica compatible.
3. Mantener el modelo actual sin dimensión independiente: se descarta porque impide representar el caso demostrativo del Texto A sin falsificar la naturaleza de la fuente.

## Consecuencias y controles

- La migración añade columnas, restricciones, tablas, triggers y procedimientos; no elimina ni actualiza en sitio afirmaciones, correcciones o versiones.
- Fuentes reales existentes se clasifican a partir de su tipo del Día 3; fuentes simuladas antiguas quedan como `Tercero`, excepto la declaración profesional identificada explícitamente en el seed.
- Ninguna clasificación de una fuente simulada convierte sus datos en hechos del cliente.
- La base final debe aplicarse con respaldo y autorización; esta decisión no autoriza ejecutar SQL sobre la base existente.
- La corrección de afirmaciones sigue usando `registrar_version_afirmacion`; la ingesta crea la primera versión y mantiene su trazabilidad técnica.
- La clasificación de `DEMO-F-A/B/C` está separada de su naturaleza simulada. El extractor muestra `SIMULADO` junto a los estados de evidencia de esas propuestas y no las presenta como hechos reales.
- Los campos `cargos.familia_funcional VARCHAR(255)` y `cargos.nivel VARCHAR(100)` admiten `NULL` cuando no exista evidencia; no se usan categorías inventadas. `titulo_original` e `idioma_titulo` continúan siendo obligatorios. `database/migracion_dia4_ajustes.sql` aplica este cambio sin actualizar filas y reemplaza la rutina preservando `DEFINER`, transacciones y grants mínimos.
- La rutina serializa escrituras concurrentes mediante bloqueo de la fila fuente. PHP solo trata una colisión de clave única como reproceso inocuo si verifica la misma fuente, clave, sujeto, atributo y valor; cualquier otra violación de integridad se informa.
- P2 y P3 muestran «No consignado» para valores nulos; los filtros de P2 incluyen esa opción sin asignarla como valor de base de datos. P1 y la lógica de P4 no se modifican.
- La pantalla de persistencia falla de forma cerrada hasta comprobar en modo lectura tanto las columnas anulables como la definición actualizada del procedimiento. El usuario reportó la aplicación de la migración de ajustes, pero este cierre no consultó la base para volver a comprobarla.
- E5 fue confirmado por el usuario: las herramientas MCP se ejecutaron y el INSERT de comprobación fue denegado por permisos. El servidor requiere `preverix_mcp` y el rol activo `preverix_mcp_ro`; no se verificaron de nuevo la cuenta ni los grants efectivos.
