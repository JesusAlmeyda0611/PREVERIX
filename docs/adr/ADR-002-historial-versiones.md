# ADR-002: Historial de versiones de afirmaciones

- **Identificador:** ADR-002
- **Título:** Conservación de versiones anteriores en correcciones de afirmaciones
- **Estado:** Adoptada e implementada en el diseño, la persistencia PHP y el procedimiento SQL; la instalación limpia aislada y las pruebas específicas de concurrencia siguen pendientes.
- **Autor:** Almeyda Chico Jesús Jean Piere
- **Proyecto:** PREVERIX - Proyecto individual

## Contexto y problema arquitectónico

Las afirmaciones pueden corregirse al aparecer nueva evidencia, cambiar su vigencia o rectificar un atributo registrado. Sobrescribir el registro existente destruiría el contexto previo y dificultaría explicar cuándo ocurrió el cambio y cuál fue su fuente.

El Documento 1 exige una persistencia con historial que no se sobrescribe. El Documento 2 fija INV-6: una corrección crea una nueva versión y la anterior pasa a histórico. El modelo de datos debe conservar la fuente original, el contenido anterior y la relación entre versiones.

El problema arquitectónico consiste en seleccionar una estrategia de versionado que conserve trazabilidad, evite ciclos y permita consultar una cadena completa sin modificar datos históricos.

## Decisión adoptada

Se adopta el versionado mediante filas relacionadas de la entidad Afirmación:

1. Cada corrección crea un nuevo `afirmacion_id`.
2. La nueva versión incrementa `version`.
3. La nueva fila registra `afirmacion_anterior_id` con referencia a la versión inmediata anterior.
4. La primera versión de una afirmación tiene `afirmacion_anterior_id = NULL`.
5. La versión anterior conserva el contenido original, la fuente original, el estado de evidencia y las fechas originales.
6. Como parte de la misma corrección, la versión anterior cambia su estado de vigencia a `Histórico` y se marca mediante `es_historico = true`. El estado de evidencia no cambia.
7. La aplicación rechaza autorreferencias y cadenas circulares.
8. Una versión solo puede apuntar a una versión anterior de la misma afirmación.
9. Consultar el historial muestra la cadena completa en orden de versión.
10. La inserción de la nueva versión y la actualización de la versión anterior se ejecutan dentro de una transacción MySQL. Si cualquiera de las operaciones falla, la transacción se revierte y ninguna de las dos modificaciones persiste.
11. La operación serializa las correcciones de una misma cadena mediante el bloqueo transaccional de la versión activa y comprueba que exista una sola versión activa antes de continuar. Se considera activa una versión que no está en vigencia `Histórico` y tiene `es_historico = false`. Si otra corrección ya avanzó la cadena, la nueva operación se rechaza y debe reintentarse sobre la versión vigente.
12. Cada fila conserva `fecha_creacion` obligatoria, de tipo `DATETIME`, asignada por PHP al crearla y no modificada después.
13. `motivo_correccion` se registra en la nueva versión corregida y debe ser no vacío; solo la primera versión, que no corrige otra, puede tener este campo nulo.
14. La escritura inicial y las correcciones se realizan exclusivamente mediante el procedimiento almacenado MySQL `registrar_version_afirmacion`, declarado con `SQL SECURITY DEFINER`.
15. La cuenta de ejecución PHP no recibe permisos directos `INSERT`, `UPDATE` ni `DELETE` sobre `afirmaciones` ni `afirmacion_fuente`; recibe lectura y `EXECUTE` sobre el procedimiento. La edición directa del contenido o de su asociación histórica de fuentes no es un camino autorizado.
16. El procedimiento ejecuta la transacción completa: bloquea la versión activa, comprueba unicidad y vigencia, inserta la nueva fila y su asociación a la fuente, y actualiza en la versión anterior únicamente la vigencia a `Histórico` y `es_historico` a verdadero. Ante cualquier fallo hace rollback y devuelve el error.
17. Una clave foránea autorreferencial y una restricción única sobre `afirmacion_anterior_id` impiden referencias inválidas y bifurcaciones. La rutina acepta solo un padre activo y crea el número consecutivo siguiente; con DML directo denegado a la aplicación, la relación estrictamente descendente impide autorreferencias y ciclos.

El versionado no elimina ni sustituye la fila anterior en sitio.

## Justificación técnica

Una clave foránea opcional `afirmacion_anterior_id` representa explícitamente la relación entre versiones y permite una consulta histórica estructurada. Mantener una fila por versión conserva datos completos y evita reconstruir el estado anterior desde campos auxiliares. `fecha_creacion` permite ordenar y fechar cada registro sin alterar versiones previas; `motivo_correccion` explica el cambio en la fila nueva, en vez de sobrescribir el motivo de la versión anterior.

La transición debe ser atómica: bloquear la versión activa, crear la nueva versión y marcar la anterior como histórica son una sola operación lógica dentro de una transacción MySQL. La validación de versión previa, número mayor, unicidad de versión activa y ausencia de ciclos evita cadenas inconsistentes y bifurcadas.

Esta decisión satisface INV-6 y permite auditar el origen de cada corrección sin convertir el historial en una fuente nueva.

La transacción desde PHP, por sí sola, no impediría que otra ruta escribiera directamente en la tabla. Para que la garantía aplique también frente a escrituras SQL de la cuenta de ejecución, MySQL restringe los privilegios de esa cuenta y ofrece un único procedimiento de escritura. El procedimiento no habilita edición en sitio: en una corrección cambia solo los dos campos de historicidad de la versión anterior y crea una fila nueva.

## Alternativas consideradas y descartadas

### Sobrescribir la afirmación existente

**Motivo de descarte:** elimina el estado anterior e impide demostrar cuándo, por qué y con qué fuente cambió el dato. Contradice INV-6 y reduce la trazabilidad.

### Eliminar y reemplazar el registro anterior

**Motivo de descarte:** conserva solo el nuevo dato, aunque reutilice el mismo identificador. No permite consultar el historial ni relacionar versiones entre sí.

### Mantener versiones en una única tabla sin referencia

**Motivo de descarte:** los registros podrían aumentar sin una relación explícita, lo que haría ambiguo qué filas forman una misma cadena y permitiría ciclos o inconsistencias.

### Mantener versiones relacionadas mediante claves foráneas

**Motivo seleccionado:** la opción adoptada permite identidad propia por versión, clave anterior explícita, consulta estructurada y aplicación de reglas de integridad.

### Crear una versión y actualizar la anterior sin transacción

**Motivo de descarte:** un fallo intermedio podría dejar dos versiones activas o marcar la anterior como histórica sin que la nueva se haya creado. Se exige atomicidad mediante transacción MySQL.

## Consecuencias positivas

- Las correcciones son reversibles en el sentido de consulta histórica.
- La versión anterior permanece disponible con su contenido, fuente, estado de evidencia y fechas originales; su vigencia cambia a `Histórico`.
- La fecha de creación de cada versión permanece inmutable y cada corrección conserva su motivo en la nueva fila.
- El sistema puede mostrar qué afirmación reemplazó a otra.
- Los informes pueden distinguir la versión vigente o pendiente de las versiones históricas.
- La transacción evita persistir solo la mitad de una corrección.

## Consecuencias negativas y limitaciones

- Cada corrección genera registros adicionales y puede aumentar el volumen de almacenamiento.
- Las consultas deben seleccionar explícitamente la versión activa si no desean incluir el historial.
- La aplicación debe validar la cadena y serializar correcciones concurrentes de una misma afirmación.
- MySQL debe permitir transacciones para que la inserción y actualización se reviertan conjuntamente ante un error.
- La cuenta con privilegios para definir el procedimiento debe protegerse; una cuenta administrativa privilegiada aún puede modificar datos y queda fuera de las garantías asignadas a la cuenta de ejecución.
- El procedimiento almacenado y sus permisos elevan el trabajo de configuración y mantenimiento de la base de datos.
- La eliminación física posterior requeriría una decisión separada y no debe usarse para implementar una corrección ordinaria.
- El indicador histórico no reemplaza una revisión de vigencia ni una validación de fuente.

## Requisitos relacionados

- R-12: crear una nueva versión y conservar la versión anterior.

También existen requisitos relacionados con la integridad de cada versión, sin definir el versionado de decisiones del expediente ni de acciones:

- R-01: toda versión factual debe conservar fuente.
- R-11: la versión activa y la versión histórica conservan estados válidos.

R-10 trata de las decisiones del expediente y R-16 del registro de acciones. Ninguno especifica versionado de afirmaciones ni se incluye como requisito de esta decisión.

## Invariantes relacionados

- INV-1: ninguna versión puede quedar sin fuente si representa una afirmación factual.
- INV-5: cada versión conserva exactamente un estado de evidencia y uno de vigencia.
- INV-6: una corrección crea una nueva versión y la anterior pasa a histórico.

## Elementos del diseño afectados

- Tabla `afirmaciones`.
- Campo `afirmacion_anterior_id`, clave foránea opcional hacia `afirmaciones`.
- Campo `version`.
- Campo `fecha_creacion`, `DATETIME` obligatorio e inmutable.
- Campo `motivo_correccion`, requerido y no vacío para versiones corregidas; nulo solo para la primera versión.
- Campo `es_historico`.
- Estado de vigencia `Histórico`.
- Validación de correcciones en la aplicación PHP.
- Procedimiento MySQL `registrar_version_afirmacion` con `SQL SECURITY DEFINER`.
- Transacción MySQL que inserta la nueva versión y su asociación de fuente, y actualiza la anterior de forma atómica.
- Cuenta de ejecución PHP con lectura y `EXECUTE`, sin DML directo en `afirmaciones` ni `afirmacion_fuente`.
- Clave foránea y restricción única en `afirmacion_anterior_id`; comprobación del bloqueo, orden de versiones, ciclo y única versión activa dentro del procedimiento.
- P3 Detalle de evidencia y P4 Registro o corrección de afirmaciones.
- Consulta de historial.

Esta decisión se limita al historial de afirmaciones. No define ni sustituye el historial de decisiones del expediente (R-10), que el diseño separa en la tabla técnica `historial_decisiones_expediente` y las tareas T-005, T-006 y T-011, ni el seguimiento de acciones (R-16).

## Tareas relacionadas

- T-009: implementar versionado histórico de afirmaciones.
- T-013: crear y consultar afirmaciones con fuente y estados.
- T-032: probar los ocho invariantes.
- T-034: probar correcciones sucesivas, integridad histórica y prohibición de ciclos.
- T-039: definir el procedimiento MySQL y los permisos de la cuenta de aplicación.
- T-043: verificar en el futuro los permisos directos, atomicidad y versión nueva/histórica.

T-005, T-006 y T-011 se relacionan con el historial de configuración del expediente de R-10, pero no forman parte de esta decisión sobre versiones de afirmaciones.

## Criterios de verificación futura

- Una corrección crea una fila nueva con un identificador distinto e incrementa `version`.
- La fila anterior conserva su contenido, fuente, estado de evidencia y fechas originales.
- `fecha_creacion` se registra en cada fila y no se modifica; la nueva fila de corrección contiene un `motivo_correccion` no vacío. La primera versión tiene ese campo nulo.
- La fila anterior cambia únicamente su vigencia a `Histórico` y recibe `es_historico = true`.
- `afirmacion_anterior_id` apunta únicamente a una versión anterior válida.
- La primera versión tiene `afirmacion_anterior_id = NULL`.
- La aplicación rechaza autorreferencias, cualquier cadena circular y la creación de una segunda versión activa para la misma afirmación.
- La inserción de la nueva versión y la actualización histórica de la anterior se ejecutan en una única transacción MySQL.
- La transacción bloquea la versión activa y rechaza una corrección concurrente basada en una versión que ya dejó de ser activa.
- Con la cuenta de ejecución de la aplicación, los intentos directos de `INSERT`, `UPDATE` y `DELETE` sobre `afirmaciones` y `afirmacion_fuente` son denegados; el procedimiento autorizado puede crear la versión y sus asociaciones.
- El procedimiento inserta la asociación de la fuente y hace rollback también si esa escritura o la actualización histórica falla.
- La restricción única sobre `afirmacion_anterior_id` rechaza una segunda versión hija de la misma versión.
- La cuenta administrativa no se utiliza para demostrar los permisos limitados de la aplicación.
- Si falla cualquiera de las dos operaciones, ninguna modificación persiste.
- La consulta de historial muestra todas las versiones relacionadas sin sobrescribir ninguna.
- La consulta muestra la fecha de creación de cada versión y el motivo registrado para cada corrección.
- Una prueba negativa solo sería aprobada si los intentos de ciclo, autorreferencia o doble versión activa fueran rechazados. Los resultados E1–E5 no equivalen a esos casos negativos; la instalación aislada y la comprobación específica de concurrencia siguen pendientes.