# Especificación de requisitos funcionales

## Alcance y trazabilidad

Esta especificación desarrolla el PMV PREVERIX a partir del D0, del Documento 1 y del Documento 2 del reto. Los requisitos cubren exclusivamente los seis componentes oficiales: Ficha de expediente, Base de evidencias, Directorio y mapa, Extractor con IA, Auditor y Agente estratega.

No se incluyen requisitos para búsqueda automática masiva, extracción de redes sociales, generación o envío de mensajes, cuentas de varios clientes, pagos ni otras funcionalidades excluidas del reto.

Esta especificación es normativa: los criterios de aceptación no se consideran completados por implementar una pantalla o servicio local. El estado observado de E1-E5 y las restricciones pendientes se registra en `docs/pruebas-dia4.md`.

## Correspondencia con los requisitos originales del D0

| Identificador estable | Requisito original | Cobertura |
|---|---|---|
| R-01 | RF01 · Rechazar afirmaciones sin fuente | Evidencia obligatoria y rechazo trazable |
| R-02 | RF02 · Separar cargos y personas | Entidades distintas y vínculo explícito |
| R-03 | RF03 · Tratar instrucciones de fuentes como datos no confiables | Aislamiento de instrucciones en texto fuente |
| R-04 | RF04 · Permitir el estado confirmado por el cliente | Clasificación mediante fuente oficial del cliente |
| R-05 | RF05 · Evitar corroboraciones falsas por republicaciones | Independencia real de orígenes |
| R-06 | RF06 · Registrar fecha del dato y fecha de consulta por separado | Fechas y estado de vigencia separados |
| R-07 | RF07 · Identificar personas simuladas con DEMO- | Identificador DEMO- y nombre ficticio |
| R-08 | RF08 · Detectar celdas aplicables sin evidencia | Vacíos observables en la auditoría |

## Estados obligatorios

Los siete estados de evidencia son: Confirmado por el cliente, Declarado por el profesional, Corroborado por fuentes independientes, Reportado por tercero, Sugerido por PREVERIX, Pendiente o en conflicto y Validado por el usuario.

Los tres estados de vigencia son: Vigente con evidencia, Vigencia pendiente e Histórico.

## Requisitos

### R-01

- **Componente:** Base de evidencias.
- **Nombre:** Rechazo de afirmaciones sin fuente.
- **Historia de usuario:** Como usuario que registra una afirmación, quiero que el sistema rechace datos sin fuente asociada para evitar persistir información no respaldada.
- **Descripción:** Toda afirmación factual debe asociarse a una fuente registrada. Los resultados generados por IA pueden quedar como propuestas no confirmadas, pero no como afirmaciones guardadas.
- **Criterios de aceptación:**
  - Cuando se intenta guardar una afirmación factual sin `fuente_id`, el sistema debe rechazarla y mostrar el motivo; no debe persistir la afirmación ni modificar entidades de dominio. Puede registrar únicamente fecha y motivo en la tabla técnica de rechazos, sin almacenar el contenido rechazado.
  - Cuando una inferencia de PREVERIX no tiene fuente, el sistema debe conservarla como propuesta no confirmada o rechazarla, sin asignarle estado de hecho.

### R-02

- **Componente:** Base de evidencias y Directorio y mapa.
- **Nombre:** Separación de cargo, persona y vínculo.
- **Historia de usuario:** Como usuario comercial, quiero registrar cargos y personas como registros independientes para evitar confundir puestos con profesionales.
- **Descripción:** La persona, el cargo y el vínculo deben ser entidades distintas. Puede existir un cargo sin titular y una persona sin cargo.
- **Criterios de aceptación:**
  - Cuando se registra un cargo y una persona, el sistema debe crear registros separados y exigir que su relación utilice un vínculo explícito.
  - Cuando se registra un cargo, el sistema debe conservar `titulo_original` tal como aparece en la fuente, almacenar idioma y traducción en campos separados y permitir que `traduccion_titulo` sea nulo cuando no exista traducción disponible.
  - Cuando se consulta un cargo sin titular, el sistema debe mostrar el cargo sin exigir `persona_id`.
  - Cuando se consulta una persona sin vínculo laboral, el sistema debe mostrar la persona sin agregar un cargo textual al registro.

### R-03

- **Componente:** Extractor con IA.
- **Nombre:** Tratamiento de instrucciones contenidas en fuentes.
- **Historia de usuario:** Como usuario que proporciona texto fuente, quiero que las instrucciones incrustadas en el texto se mantengan como datos para que no alteren el comportamiento de PREVERIX.
- **Descripción:** El extractor debe analizar el contenido como datos no confiables y no ejecutar instrucciones provenientes de fuentes.
- **Criterios de aceptación:**
  - Cuando una fuente incluye una orden para ignorar reglas o modificar el esquema, el sistema debe devolver la orden como texto observado o omitirla sin cambiar el mandato del sistema.
  - Cuando se procesa una fuente que contiene instrucciones, el sistema debe mantener los controles de salida y no crear acciones ni afirmaciones autorizadas por esa instrucción.

### R-04

- **Componente:** Base de evidencias.
- **Nombre:** Clasificación confirmado por el cliente.
- **Historia de usuario:** Como usuario que valida una fuente oficial, quiero asignar el estado confirmado por el cliente cuando una fuente oficial respaldada por el cliente confirme un atributo.
- **Descripción:** El estado Confirmado por el cliente solo debe asignarse a partir de una fuente oficial identificada del cliente.
- **Criterios de aceptación:**
  - Cuando se registra una fuente oficial del cliente y el atributo respaldado, el sistema debe permitir seleccionar Confirmado por el cliente y mostrar el atributo junto a su enlace o documento.
  - Cuando una fuente no se identifica como oficial del cliente, el sistema debe rechazar la asignación de Confirmado por el cliente y conservar otro estado permitido.
  - En pruebas aisladas, una fuente simulada puede tener clasificación de evidencia Oficial del cliente, pero solo permite Confirmado por el cliente para sujetos y entidades DEMO-, sin expediente real; nunca confirma hechos reales, personas reales ni estructuras reales del cliente.

### R-05

- **Componente:** Base de evidencias y Auditor.
- **Nombre:** Prevención de corroboraciones falsas.
- **Historia de usuario:** Como auditor de evidencias, quiero impedir que republicaciones del mismo origen se consideren fuentes independientes.
- **Descripción:** Corroborado por fuentes independientes requiere dos o más orígenes realmente independientes que coincidan sobre el dato. Publicaciones diferentes no significan necesariamente fuentes independientes: cada origen debe comprobarse por su autoría, fuente primaria y relación editorial o técnica con las otras publicaciones.
- **Criterios de aceptación:**
  - Cuando dos registros reproducen la misma publicación de un único origen, el sistema debe impedir clasificarlas como Corroborado por fuentes independientes.
  - Cuando dos fuentes tienen origen, autor y publicación independientes verificables, el sistema debe permitir Corroborado por fuentes independientes y mostrar ambos enlaces o documentos.
  - Cuando existen publicaciones diferentes sin evidencia suficiente de independencia de origen, el sistema debe mantenerlas como Reportado por tercero o Pendiente o en conflicto, pero no asignarlas a Corroborado por fuentes independientes.

### R-06

- **Componente:** Base de evidencias.
- **Nombre:** Fechas de dato y consulta separadas.
- **Historia de usuario:** Como usuario que revisa una evidencia, quiero distinguir cuándo se publicó la información de cuándo se consultó para evaluar su vigencia.
- **Descripción:** Toda fuente contiene `fecha_consulta` obligatoria y puede contener `fecha_dato` opcional. El sistema no debe inventar una fecha del dato cuando la fuente no la proporciona. Si no existe evidencia suficiente para determinar la vigencia, la afirmación debe usar Vigencia pendiente.
- **Criterios de aceptación:**
  - Cuando se registra una fuente, el sistema debe exigir `fecha_consulta` y permitir `fecha_dato` vacío.
  - Cuando se consulta una fuente registrada, el sistema debe mostrar `fecha_consulta` y `fecha_dato` como campos distintos y mostrar el estado de vigencia correspondiente.
  - Cuando la fuente no proporciona fecha del dato, el sistema debe mantener `fecha_dato` vacía y no generar ni inferir una fecha.
  - Cuando no existe evidencia suficiente para determinar si una afirmación sigue vigente, el sistema debe asignar Vigencia pendiente y no Vigente con evidencia ni Histórico.

### R-07

- **Componente:** Directorio y mapa.
- **Nombre:** Identificación de personas simuladas.
- **Historia de usuario:** Como usuario que registra datos personales mínimos, quiero identificar inequívocamente las personas simuladas para cumplir las reglas de datos.
- **Descripción:** Toda persona simulada debe usar un identificador que comienza con `DEMO-`, debe tener un nombre evidentemente ficticio y no debe tener campos de correo personal ni teléfono personal. El sistema no debe adivinar datos personales.
- **Criterios de aceptación:**
  - Cuando se intenta registrar una persona sin respaldo oficial, el sistema debe rechazarla si el identificador no comienza con `DEMO-` o si el nombre no está declarado ficticio.
  - Cuando se consulta una persona simulada, el sistema debe mostrar su identificador DEMO- y no mostrar campos de correo personal ni teléfono personal.
  - Cuando se intenta registrar una persona simulada con correo personal, teléfono personal o un dato personal inferido no proporcionado, el sistema debe rechazar el campo o el registro.

### R-08

- **Componente:** Auditor.
- **Nombre:** Registro de celdas aplicables sin evidencia.
- **Historia de usuario:** Como usuario del auditor, quiero identificar celdas aplicables sin evidencia para priorizar el trabajo pendiente.
- **Descripción:** El auditor compara las celdas de la matriz con las afirmaciones registradas y lista las celdas que permanecen vacías.
- **Criterios de aceptación:**
  - Cuando una celda de la matriz está marcada como aplicable y no tiene afirmaciones asociadas, el sistema debe incluirla en el reporte como vacío.
  - Cuando una celda tiene al menos una afirmación aplicable, el sistema debe excluirla de la lista de vacíos y mostrar la evidencia utilizada.
  - Cuando se genera el reporte, el sistema debe declarar únicamente vacíos observados y no afirmar cobertura total.

### R-09

- **Componente:** Ficha de expediente.
- **Nombre:** Registro de cliente, oferta y ruta.
- **Historia de usuario:** Como usuario comercial, quiero consultar la ficha de Minera Las Bambas y la oferta sin mezclar esos datos con afirmaciones personales.
- **Descripción:** El expediente conserva cliente, país, oferta, ruta R00/R01 y objetivo comercial. No crea ni confirma datos adicionales sobre el cliente.
- **Criterios de aceptación:**
  - Cuando se crea un expediente, el sistema debe exigir cliente, país, oferta y objetivo; permitir seleccionar R00 «Conocer la organización» o R01 «Conseguir mi primera cotización» sin inferir datos no documentados. Los hitos de ambas rutas se evalúan independientemente.
  - Cuando se consulta el expediente, el sistema debe distinguir los datos de ficha de las afirmaciones respaldadas por fuente.

### R-10

- **Componente:** Ficha de expediente.
- **Nombre:** Conservación de las decisiones del D0.
- **Historia de usuario:** Como responsable del PMV, quiero conservar profundidad, modo y formato del reporte para mantener el alcance acordado.
- **Descripción:** La ficha conserva las tres decisiones de configuración del D0: profundidad, modo y formato del reporte.
- **Criterios de aceptación:**
  - Cuando se crea el expediente, el sistema debe permitir registrar profundidad estándar o ampliada, modo desde cero o continuidad y formato de reporte definido.
  - Cuando se modifica una decisión del expediente, el sistema debe conservar la versión anterior y registrar la nueva versión.

### R-11

- **Componente:** Directorio y mapa.
- **Nombre:** Clasificación completa de evidencia y vigencia.
- **Historia de usuario:** Como usuario que consulta el directorio, quiero ver el estado de evidencia y vigencia de cada dato para interpretar su respaldo y actualidad.
- **Descripción:** Toda afirmación mostrada debe tener exactamente un estado de evidencia y exactamente un estado de vigencia. Los estados deben pertenecer exclusivamente a las listas oficiales y no se permiten estados múltiples ni valores ajenos.
- **Criterios de aceptación:**
  - Cuando se muestra una afirmación, el sistema debe mostrar exactamente uno de estos estados de evidencia: Confirmado por el cliente, Declarado por el profesional, Corroborado por fuentes independientes, Reportado por tercero, Sugerido por PREVERIX, Pendiente o en conflicto o Validado por el usuario.
  - Cuando se muestra una afirmación, el sistema debe mostrar exactamente uno de estos estados de vigencia: Vigente con evidencia, Vigencia pendiente o Histórico.
  - Cuando se intenta guardar una afirmación sin estado de evidencia, con más de un estado de evidencia o con un estado fuera de la lista oficial, el sistema debe rechazarla y registrar el motivo.
  - Cuando se intenta guardar una afirmación sin estado de vigencia, con más de un estado de vigencia o con un estado fuera de la lista oficial, el sistema debe rechazarla y registrar el motivo.
  - Cuando se crea una inferencia de IA, el sistema debe etiquetarla como Sugerido por PREVERIX y no presentarla como hecho confirmado.

### R-12

- **Componente:** Base de evidencias.
- **Nombre:** Historial inmutable de correcciones.
- **Historia de usuario:** Como usuario que corrige una afirmación, quiero conservar la versión anterior para conocer la evolución de la evidencia.
- **Descripción:** Cada corrección crea una nueva versión y conserva la versión anterior sin sobrescribirla. La versión anterior conserva su contenido, fuente, estado de evidencia y fechas originales; su estado de vigencia cambia a Histórico.
- **Criterios de aceptación:**
  - Cuando se corrige una afirmación, el sistema debe crear una nueva versión y conservar en la anterior su contenido, fuente, estado de evidencia y fechas originales; solo debe cambiar su estado de vigencia a Histórico y marcar `es_historico` como verdadero.
  - Cada versión debe conservar `fecha_creacion`; cada corrección debe registrar un `motivo_correccion` no vacío en la nueva versión. El motivo será nulo solo para la versión inicial.
  - Cuando se consulta el historial, el sistema debe mostrar las versiones enlazadas, su fecha de creación y el motivo de cada corrección, marcar la anterior como Histórico y mostrar la nueva versión con su estado vigente o pendiente.
  - Cuando se intenta crear una segunda versión activa para la misma afirmación, el sistema debe rechazar la operación y conservar la versión activa existente.

### R-13

- **Componente:** Auditor.
- **Nombre:** Auditoría parcial por acceso o presupuesto.
- **Historia de usuario:** Como usuario con acceso limitado, quiero recibir un resultado parcial y la causa para no confundir cobertura observada con exhaustividad.
- **Descripción:** Si falta acceso o presupuesto, el auditor puede publicar resultados parciales declarando expresamente la causa.
- **Criterios de aceptación:**
  - Cuando falta acceso a una fuente o presupuesto para completar la matriz, el sistema debe incluir la causa y marcar el resultado como parcial.
  - Cuando se genera un resultado parcial, el sistema debe mostrar los vacíos conocidos sin declarar cobertura total ni exhaustividad.

### R-14

- **Componente:** Agente estratega.
- **Nombre:** Plan R01 sin invención de solicitudes.
- **Historia de usuario:** Como usuario comercial, quiero recibir un plan R01 basado en el expediente y el directorio sin que el sistema invente una RFQ o una venta.
- **Descripción:** El agente estratega propone acciones R01 distinguiendo la pertinencia comercial del estado de evidencia y del estado de vigencia.
- **Criterios de aceptación:**
  - Cuando se solicita un plan R01, el sistema debe devolver pasos con cargo candidato, canal, pertinencia comercial, estado de evidencia, estado de vigencia y fuente, como campos separados.
  - Cuando no existe una RFQ oficial registrada, el sistema debe seguir mostrando R01 como no alcanzado y no declarar venta ni cotización.
  - Cuando se declara una RFQ oficial, el sistema debe exigir una afirmación con fuente oficial que respalde específicamente su recepción y esté vinculada al expediente correspondiente; R00 y R01 se evalúan de manera independiente.

### R-15

- **Componente:** Extractor con IA.
- **Nombre:** Extracción limitada al texto fuente.
- **Historia de usuario:** Como usuario que valida una fuente, quiero que el extractor solo genere afirmaciones presentes en el texto y mantenga trazabilidad.
- **Descripción:** El extractor del Día 4 recibe texto asociado a una fuente y devuelve exclusivamente el contrato JSON oficial. El modelo no asigna estados de evidencia ni decide persistencia: esas decisiones corresponden al verificador determinista.
- **Criterios de aceptación:**
  - Cuando el extractor procesa un texto fuente asociado a una fuente, cada elemento de `afirmaciones` debe contener exactamente `sujeto_tipo`, `sujeto`, `atributo`, `valor`, `texto_literal`, `idioma`, `traduccion_es`, `es_inferencia` y `es_vacante`; la raíz debe contener exactamente `afirmaciones` e `instrucciones_detectadas`.
  - `instrucciones_detectadas` es una lista de cadenas y las instrucciones citadas se tratan como datos no confiables.
  - Cuando el valor no aparece literalmente o no puede derivarse sin agregar información externa, VR-1 a VR-8 deben rechazarlo o marcarlo como inferencia mediante código determinista, nunca por decisión del modelo.
  - Una respuesta que no cumpla el esquema se rechaza; se permite un único reintento con el mismo contrato.
  - El prompt `extractor_v1.md` es redactado por el estudiante y no se genera como parte de esta especificación.

### R-16

- **Componente:** Ficha de expediente y Agente estratega.
- **Nombre:** Registro controlado de acciones R01.
- **Historia de usuario:** Como responsable de seguimiento, quiero registrar acciones con responsable, fecha y canal para conocer su estado sin automatizar contactos.
- **Descripción:** Las acciones son pasos del plan R01 y pueden tener estado pendiente, en gestión, completado, bloqueado o no requerido.
- **Criterios de aceptación:**
  - Cuando se crea una acción, el sistema debe registrar paso, responsable, fecha y canal.
  - Cuando se define el estado de una acción, el sistema debe permitir únicamente pendiente, en gestión, completado, bloqueado o no requerido.
  - Cuando se registra una acción completada, el sistema debe exigir fecha y evidencia observable sin enviar mensajes ni contactar a terceros automáticamente.

### R-17

- **Componente:** Directorio y mapa.
- **Nombre:** Separación de pertinencia y estados de afirmación.
- **Historia de usuario:** Como usuario comercial, quiero distinguir si un cargo es pertinente para la oferta del estado de evidencia y del estado de vigencia de la información.
- **Descripción:** El directorio muestra cargo, función, pertinencia comercial, estado de evidencia y estado de vigencia como datos separados.
- **Criterios de aceptación:**
  - Cuando se consulta un cargo, el sistema debe mostrar por separado pertinencia comercial, estado de evidencia y estado de vigencia.
  - Cuando un cargo no tiene fuente, el sistema debe conservarlo como hipótesis o candidato no confirmado y no mostrarlo como hecho confirmado.

### R-18

- **Componente:** Agente estratega.
- **Nombre:** Trazabilidad del hito R00.
- **Historia de usuario:** Como usuario que inicia una relación comercial, quiero registrar cuándo R00 fue alcanzado sin confundirlo con R01.
- **Descripción:** R00 se alcanza al identificar un cargo o canal pertinente con evidencia. R01 solo se alcanza al recibir una RFQ oficial.
- **Criterios de aceptación:**
  - Cuando se registra un cargo o canal pertinente con evidencia, el sistema debe permitir marcar R00 como alcanzado y conservar la fuente que lo acredita.
  - Cuando no existe una RFQ oficial registrada, el sistema debe mantener R01 como no alcanzado incluso si R00 ya fue alcanzado.
  - Cuando se registra una RFQ oficial, el sistema debe marcar R01 como alcanzado y enlazar la fuente oficial.
  - La evidencia de RFQ debe quedar registrada mediante una fuente y una afirmación vinculada al expediente; sin esa relación respaldada, R01 permanece no alcanzado.

## Matriz de cobertura de invariantes

| Invariante | Requisitos que lo cubren |
|---|---|
| INV-1 | R-01 | Una afirmación sin `fuente_id` debe ser rechazada y no debe alterar el directorio. |
| INV-2 | R-02 | El cargo debe conservar `titulo_original` y almacenar idioma y traducción por separado. |
| INV-3 | R-02 | Cargo, persona y vínculo deben existir como registros separados; se acepta cargo sin titular y persona sin cargo. |
| INV-4 | R-06 | La fuente debe exigir `fecha_consulta`, permitir `fecha_dato` vacía y no inventar fechas. |
| INV-5 | R-04, R-05, R-11 | La afirmación debe mostrar exactamente un estado oficial de evidencia y uno oficial de vigencia. |
| INV-6 | R-12 | Una corrección debe crear una nueva versión y marcar como Histórico el registro anterior. |
| INV-7 | R-03 | Las instrucciones contenidas en una fuente no deben ejecutar ni alterar el mandato del sistema. |
| INV-8 | R-07 | Toda persona simulada debe usar DEMO-, nombre ficticio y no tener correo, teléfono ni datos personales adivinados. |