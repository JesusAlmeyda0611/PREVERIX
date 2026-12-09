# PREVERIX — Validación documental

**Autor:** Almeyda Chico Jesús Jean Piere
**Modalidad:** Individual
**Proyecto:** PREVERIX
**Fecha de revisión documental:** 5 de diciembre de 2026

Este documento es una revisión documental con corte al 5 de diciembre de 2026: contrasta la especificación del PMV con el D0, los documentos del reto y el historial disponible de la conversación de GitHub Copilot. Es anterior al commit `60459db`, registrado el 6 de diciembre de 2026, que incorpora los archivos de aplicación y los SQL principales. Por tanto, las referencias a tareas futuras, ausencia de implementación o falta de pruebas describen ese corte histórico y no el estado actual. Para el estado posterior, consultar `tasks.md` y `bitacora-dia3.md`. Este documento no acredita pruebas funcionales.

Fuentes principales: [D0.pdf](./D0.pdf), los documentos originales del reto —Documento 1, *Caso y entrega del Día 1*, y Documento 2, *Día 2: Especificar y diseñar*—, [product.md](../.kiro/steering/product.md), [tech.md](../.kiro/steering/tech.md), [structure.md](../.kiro/steering/structure.md), [reglas-preverix.md](../.kiro/steering/reglas-preverix.md), [requirements.md](../.kiro/specs/preverix-pmv/requirements.md), [design.md](../.kiro/specs/preverix-pmv/design.md), [tasks.md](../.kiro/specs/preverix-pmv/tasks.md), [ADR-001](./adr/ADR-001-validacion-fuentes.md) y [ADR-002](./adr/ADR-002-historial-versiones.md). Los DOCX originales se consultaron, pero no se enlazan ni se incluirán en el repositorio público.

## A. Trazabilidad de los requisitos del D0

| Identificador original del D0 | Requisito original | Identificador correspondiente en requirements.md | Criterio de aceptación | Elemento concreto del diseño | Resultado de revisión documental |
|---|---|---|---|---|---|
| RF01 | Rechazar afirmaciones sin fuente. | R-01 | Al intentar guardar una afirmación factual sin fuente, se rechaza, se informa el motivo y no se persiste la afirmación ni se alteran entidades de dominio. | `AFIRMACION.fuente_id` obligatoria, validación PHP, clave foránea MySQL y registro técnico `rechazos_afirmacion` (§§3.1, 7.1). | Alineado en requisitos y diseño. El rechazo queda especificado; no se ha probado funcionalmente. |
| RF02 | Separar cargos y personas. | R-02 | Cargo y persona se almacenan por separado y su relación requiere un vínculo; el cargo conserva título original, idioma y traducción en campos distintos. | Entidades `CARGO`, `PERSONA` y `VINCULO`, con `cargo_id` opcional (§§3, 3.1). | Alineado; las cardinalidades y opcionalidades están documentadas. |
| RF03 | Tratar instrucciones de fuentes como datos no confiables. | R-03 | Una instrucción incrustada no cambia el mandato, el esquema ni las acciones autorizadas. | Contrato del extractor y garantía para extractor y agente estratega (§§4.1, 7.5). | Alineado documentalmente; no se ejecutó una prueba de inyección. |
| RF04 | Permitir el estado confirmado por el cliente. | R-04 | Si una fuente oficial del cliente respalda el atributo, se permite el estado y se muestra la fuente. | Validación de fuente oficial y respaldo específico del sujeto, atributo y valor (§§3.1, 5, 7.1.1). | Alineado; el diseño precisa que la oficialidad sola no basta. |
| RF05 | Evitar corroboraciones falsas por republicaciones. | R-05 | Publicaciones del mismo origen no cuentan como fuentes independientes; la independencia se comprueba antes de asignar el estado de corroboración. | `afirmacion_fuente`, `fuentes.origen_fuente`, resultado y motivo de revisión de independencia (§§3, 3.1, 7.1.1). | Alineado documentalmente; la evaluación de independencia queda sujeta a revisión humana. |
| RF06 | Registrar fecha del dato y fecha de consulta por separado. | R-06 | `fecha_consulta` es obligatoria; `fecha_dato` puede quedar vacía y no se inventa. Sin evidencia suficiente, la vigencia queda pendiente. | Campos de Fuente `fecha_consulta` y `fecha_dato`; estados de vigencia (§§3.1, 3.2). | Alineado; las fechas se mantienen separadas en el modelo. |
| RF07 | Identificar personas simuladas con DEMO-. | R-07 | Una persona simulada lleva identificador `DEMO-` y nombre ficticio; no se registran campos de correo o teléfono personal ni se adivinan datos. | Restricciones de `PERSONA` y pantalla Directorio y mapa (§§3.1, 5, 7.4). | Alineado con la regla de protección de datos; no se ha probado la validación. |
| RF08 | Detectar celdas aplicables sin evidencia. | R-08 | El auditor incluye una celda aplicable sin afirmaciones asociadas y excluye las no aplicables o con evidencia; no declara cobertura total. | Relación Afirmación–Celda y contrato del auditor, que lista vacíos observados (§§3, 4.2). | Alineado documentalmente; RF08 se mantiene como requisito original, no como invariante. |

## B. Verificación de los ocho invariantes

Los ocho invariantes aparecen en `../.kiro/steering/reglas-preverix.md`. Los criterios y elementos citados abajo se cotejaron con `requirements.md` y `design.md`; las tareas se mantienen como trabajo futuro.

| Identificador | Invariante | Archivo Steering donde aparece | Requisito relacionado | Criterio de aceptación | Elemento concreto del diseño | Tarea de implementación o prueba futura | Resultado de revisión documental |
|---|---|---|---|---|---|---|---|
| INV-1 | Una afirmación sin fuente no se guarda. | `../.kiro/steering/reglas-preverix.md` | R-01 | Una afirmación sin `fuente_id` se rechaza y no se persiste como afirmación; se informa el motivo. | `AFIRMACION.fuente_id`, validación PHP, FK a `FUENTE` y `rechazos_afirmacion` (§§3, 7.1). | T-013, T-032 | Trazado en requisitos, diseño y plan; pruebas futuras, no ejecutadas. |
| INV-2 | El título original de un cargo se conserva; idioma y traducción van separados. | `../.kiro/steering/reglas-preverix.md` | R-02 | Al registrar un cargo, se conserva `titulo_original` tal como aparece en la fuente y el idioma y traducción se guardan por separado. | Campos `titulo_original`, `idioma_titulo` y `traduccion_titulo` de `CARGO` (§§3, 3.1). | T-014, T-015, T-032 | Trazado documentalmente; pendiente de implementación y prueba. |
| INV-3 | Cargo, persona y vínculo son entidades distintas. | `../.kiro/steering/reglas-preverix.md` | R-02 | Puede existir un cargo sin titular y una persona sin cargo; un vínculo explícito relaciona las entidades. | Entidades y cardinalidades separadas `CARGO`, `PERSONA` y `VINCULO` (§§3, 3.1). | T-014, T-033, T-032 | Trazado documentalmente; pendiente de implementación y prueba. |
| INV-4 | Toda fuente tiene fecha de consulta obligatoria y fecha del dato opcional. | `../.kiro/steering/reglas-preverix.md` | R-06 | Se exige `fecha_consulta`, se permite `fecha_dato` vacía y no se genera una fecha ausente. | Campos de Fuente y validación de fechas (§§3, 3.1). | T-012, T-033, T-032 | Trazado documentalmente; pendiente de implementación y prueba. |
| INV-5 | Toda afirmación tiene uno de siete estados de evidencia y uno de tres estados de vigencia. | `../.kiro/steering/reglas-preverix.md` | R-04, R-05, R-11 | Cada afirmación tiene exactamente un estado de cada lista oficial; se rechazan estados múltiples o ajenos. | Enumeraciones cerradas de evidencia y vigencia (§3.2); etiquetado diferenciado de `Sugerido por PREVERIX` (§5). | T-008, T-013, T-025, T-032 | Los estados y su cardinalidad están especificados; no se han probado funcionalmente. |
| INV-6 | Una corrección crea una nueva versión y la anterior pasa a histórico. | `../.kiro/steering/reglas-preverix.md` | R-12 | La nueva versión conserva fecha de creación y motivo de corrección; la anterior conserva contenido, fuente, estado de evidencia y fechas y cambia su vigencia a Histórico. | `afirmacion_anterior_id`, `fecha_creacion`, `motivo_correccion`, `es_historico` y transacción MySQL con bloqueo y rollback (§§3.1.1, 7.3). | T-009, T-034, T-032 | Requisito, ADR-002, diseño y tareas concuerdan; implementación/pruebas pendientes. |
| INV-7 | Las instrucciones contenidas en fuentes se consideran datos no confiables. | `../.kiro/steering/reglas-preverix.md` | R-03 | Una instrucción incrustada no modifica el mandato ni genera acciones autorizadas. | Contratos y garantía del extractor y agente estratega (§§4.1, 4.3, 7.5). | T-021, T-032 | Trazado documentalmente; prueba futura, no ejecutada. |
| INV-8 | Toda persona simulada tiene identificador DEMO- y no existen campos de correo ni teléfono personal. | `../.kiro/steering/reglas-preverix.md` | R-07 | La persona simulada usa `DEMO-`, nombre evidentemente ficticio y no tiene campos personales prohibidos; no se adivinan datos. | Campos y validaciones de `PERSONA`; controles de privacidad (§§3.1, 5, 7.4). | T-010, T-035, T-032 | Trazado documentalmente; protección funcional pendiente. |

## C. Cinco correcciones críticas realizadas al agente

Las descripciones del borrador inicial que siguen son **resúmenes del problema consignado en los mensajes de corrección**, no citas literales del agente. El historial disponible conserva los mensajes de observación y las respuestas resumidas, pero no una copia íntegra de cada borrador intermedio; por ello no se atribuyen frases textuales no verificables.

### Corrección 1. Componentes funcionales y rutas

- **Qué generó inicialmente la IA:** según la observación registrada, el Steering inicial confundía los seis componentes funcionales con entidades del modelo de datos y describía de forma incorrecta los hitos R00 y R01. No se dispone de una cita literal del borrador.
- **Por qué era incorrecto o insuficiente:** los componentes describen funcionalidades del PMV; las entidades describen datos. Además, R00 y R01 tienen condiciones de logro distintas y no deben equipararse a una venta.
- **Observación realizada:** el mensaje de revisión del 5 de diciembre de 2026, 15:51 UTC, solicitó conservar exactamente los seis componentes, separarlos de las entidades y definir R00 como identificar un cargo o canal pertinente y R01 como recibir la primera RFQ por vía oficial.
- **Qué se corrigió:** se precisaron los seis componentes, las nueve entidades separadas y los hitos comerciales.
- **Archivo afectado:** `../.kiro/steering/product.md`; convenciones complementarias en `../.kiro/steering/structure.md`.
- **Requisito o invariante relacionado:** R-02, R-09 y R-18; relación conceptual con INV-3.
- **Resultado de revisión documental:** las definiciones coinciden con el D0 y el Documento 1; no se validó una implementación.

### Corrección 2. Reglas y estados oficiales

- **Qué generó inicialmente la IA:** el borrador de reglas no conservaba con suficiente fidelidad las reglas oficiales ni los siete estados de evidencia y tres estados de vigencia. Esta descripción resume la observación posterior; no es una cita del agente.
- **Por qué era incorrecto o insuficiente:** cambiar, omitir o reinterpretar reglas y enumeraciones comprometería la trazabilidad y los estados obligatorios de las afirmaciones.
- **Observación realizada:** en el mensaje del 5 de diciembre de 2026, 15:51 UTC, se pidió recuperar las seis reglas no negociables y las reglas de datos del Documento 1, mantener INV-1 a INV-8 y enumerar exactamente los siete estados de evidencia y los tres de vigencia.
- **Qué se corrigió:** se restituyeron las reglas, la protección de datos y los estados oficiales. La explicación de INV-6 se sincronizó después: la versión anterior conserva contenido, fuente, estado de evidencia y fechas; su vigencia pasa a Histórico.
- **Archivo afectado:** corrección directa en `../.kiro/steering/reglas-preverix.md`; la cobertura se verificó después en `../.kiro/specs/preverix-pmv/requirements.md`.
- **Requisito o invariante relacionado:** R-03, R-06, R-11 y R-12; INV-4, INV-5, INV-6 e INV-7.
- **Resultado de revisión documental:** las listas oficiales se cotejaron con los documentos del reto; no se ejecutaron pruebas de estados.

### Corrección 3. Separación y cardinalidades de cargo, persona y vínculo

- **Qué generó inicialmente la IA:** el primer modelo ER tenía una relación redundante Cargo–Vínculo y no expresaba correctamente que el cargo y la persona pueden existir sin titular o cargo, respectivamente. Se describe el problema indicado en el historial, no el diagrama original literal.
- **Por qué era incorrecto o insuficiente:** mezclar la relación laboral con la entidad Cargo o exigir titularidad impediría representar los casos permitidos por INV-3.
- **Observación realizada:** el mensaje de revisión del diseño del 5 de diciembre de 2026, 16:14 UTC, pidió eliminar la relación redundante, hacer opcional el cargo dentro de Vínculo y corregir las cardinalidades.
- **Qué se corrigió:** el modelo representa `VINCULO` como relación entre persona y organización con cargo opcional; Cargo puede existir sin titular y Persona sin cargo.
- **Archivo afectado:** `../.kiro/specs/preverix-pmv/design.md`.
- **Requisito o invariante relacionado:** R-02; INV-2 e INV-3.
- **Resultado de revisión documental:** el ER y sus restricciones son coherentes en el documento; la integridad de base de datos queda pendiente de implementación.

### Corrección 4. Asociación de afirmaciones con varias fuentes

- **Qué generó inicialmente la IA:** el diseño inicial asignaba una sola `fuente_id` por afirmación y no modelaba la asociación de múltiples fuentes de respaldo. La descripción procede de la revisión documentada.
- **Por qué era incorrecto o insuficiente:** no permitía representar de forma explícita varias fuentes que respaldaran el mismo sujeto, atributo y valor, ni documentar la revisión de independencia necesaria para evitar falsas corroboraciones.
- **Observación realizada:** durante la revisión del ADR del 6 de diciembre de 2026, 01:13 UTC, y la sincronización de las 01:23 UTC, se señaló esta limitación y se solicitó una solución documental compatible con las nueve entidades y el alcance del PMV.
- **Qué se corrigió:** se mantuvo `afirmaciones.fuente_id` obligatorio como fuente principal y se incorporó la tabla técnica `afirmacion_fuente`, con clave primaria compuesta, claves foráneas, origen de cada fuente y resultado/motivo de revisión. Dos republicaciones del mismo origen no cuentan como independientes.
- **Archivo afectado:** `../.kiro/specs/preverix-pmv/design.md`, `../.kiro/specs/preverix-pmv/tasks.md`, `../docs/adr/ADR-001-validacion-fuentes.md` y convenciones en `../.kiro/steering/structure.md`.
- **Requisito o invariante relacionado:** R-01, R-04 y R-05; INV-1 e INV-5.
- **Resultado de revisión documental:** la asociación y sus restricciones están especificadas y trazadas; no se afirma que la solución esté implementada ni que la independencia haya sido comprobada funcionalmente.

### Corrección 5. Versionado histórico, atomicidad y concurrencia

- **Qué generó inicialmente la IA:** los documentos iniciales eran inconsistentes sobre qué estados se conservaban y no especificaban la atomicidad de la corrección ni el control de operaciones concurrentes. Es un resumen del historial de revisión.
- **Por qué era incorrecto o insuficiente:** una actualización parcial podría dejar la afirmación previa y la nueva en estados incompatibles, perder trazabilidad o permitir dos versiones activas.
- **Observación realizada:** en la revisión del ADR del 6 de diciembre de 2026, 01:13 UTC, y la sincronización de las 01:23 UTC, se exigió conservar el contenido, fuente, estado de evidencia y fechas de la versión anterior, cambiar solo su vigencia a Histórico, y hacer atómica la creación de la nueva versión y la actualización de la anterior.
- **Qué se corrigió:** se documentó la fecha de creación inmutable de cada versión y el motivo no vacío de cada corrección, junto con una transacción MySQL con bloqueo de la versión activa, validación de unicidad y cadena, inserción de la nueva versión y actualización histórica de la anterior; cualquier error revierte la transacción. Se separó este historial del historial de decisiones del expediente (R-10) y del seguimiento de acciones (R-16).
- **Archivo afectado:** `../.kiro/specs/preverix-pmv/requirements.md`, `design.md`, `tasks.md`, `../docs/adr/ADR-002-historial-versiones.md`, `../.kiro/steering/structure.md` y `../.kiro/steering/reglas-preverix.md`.
- **Requisito o invariante relacionado:** R-12; INV-6. R-10 y R-16 se mantienen fuera del alcance del ADR-002.
- **Resultado de revisión documental:** requirements, diseño, ADR, Steering y tareas futuras son coherentes. El rollback y la concurrencia no se han probado.

## D. Herramienta y prompts utilizados

### Herramienta y modalidad

- **Entorno:** Visual Studio Code.
- **Herramienta de asistencia:** GitHub Copilot.
- **Modo de trabajo:** Agent.
- **Modalidad del proyecto:** Individual.
- **Kiro:** no se declara su uso; los mensajes que siguen se recuperaron del historial de instrucciones al agente de GitHub Copilot.

Los bloques reproducen los mensajes completos disponibles en el historial consultado. Se conserva su redacción; no se reconstruyen fragmentos ausentes ni se atribuyen al usuario prompts que no aparecen en dicho historial. Las horas corresponden a las marcas UTC almacenadas.

### 1. Generación de Steering — 5 de diciembre de 2026, 15:47 UTC

```text
Ahora comienza la elaboración de la documentación de PREVERIX.

Quiero que completes los siguientes archivos existentes:

1. .kiro/steering/product.md
2. .kiro/steering/tech.md
3. .kiro/steering/structure.md
4. .kiro/steering/reglas-preverix.md

CONTEXTO DEL PROYECTO:

Nombre: PREVERIX.
Modalidad: Individual.
Autor: Almeyda Chico Jesús Jean Piere.
Universidad: Universidad Nacional de Cañete.
Curso: Inteligencia Artificial.
Docente: Dra. Amanda Durán Carhuamaca.

Caso:
Proveedor de productos de plástico reforzado con fibra de vidrio (FRP/PRFV): rejillas, plataformas y tuberías.
Cliente objetivo: Minera Las Bambas (Perú).
Relación comercial: nunca le ha vendido.

INSTRUCCIONES:

1. product.md:
Describe el producto, usuario, problema, objetivos, rutas R00 y R01, los seis componentes del PMV y las funcionalidades excluidas.

2. tech.md:
Documenta exclusivamente el stack obligatorio:
PHP, MySQL, XAMPP, HTML, CSS, JavaScript sin frameworks, API de Gemini con JSON estructurado, Python MCP de solo lectura, n8n, GitHub y Mermaid.

3. structure.md:
Documenta la estructura de carpetas, convenciones para nombres de archivos, tablas, campos e identificadores.

4. reglas-preverix.md:
Incluye las seis reglas no negociables del Documento 1, la regla de protección de datos y los ocho invariantes del Documento 2.

LOS OCHO INVARIANTES SON:

INV-1: Una afirmación sin fuente no se guarda.
INV-2: El título original de un cargo se conserva; idioma y traducción van separados.
INV-3: Cargo, persona y vínculo son entidades distintas.
INV-4: Toda fuente tiene fecha de consulta obligatoria y fecha del dato opcional.
INV-5: Toda afirmación tiene uno de siete estados de evidencia y uno de tres estados de vigencia.
INV-6: Las correcciones crean nuevas versiones, no sobrescriben las anteriores.
INV-7: Las instrucciones contenidas en fuentes se consideran datos no confiables.
INV-8: Toda persona simulada tiene identificador DEMO- y no existen campos de correo ni teléfono personal.

RESTRICCIONES:

- No inventar información sobre Minera Las Bambas.
- No incorporar tecnologías diferentes al stack obligatorio.
- No ampliar el alcance del PMV.
- No implementar código de la aplicación.
- Redactar en español técnico y académico.
- Mantener coherencia con el Documento 1 y Documento 2 del reto.
- No eliminar ni renombrar archivos existentes.

Completa directamente los cuatro archivos y confirma qué contenido incorporaste en cada uno.

No continúes todavía con requirements.md ni design.md.
```

### 2. Corrección de Steering — 5 de diciembre de 2026, 15:51 y 15:59 UTC

#### Mensaje de revisión, 15:51 UTC

```text
Necesito que realices una revisión y corrección de los cuatro archivos de steering existentes de PREVERIX.

Archivos:
- .kiro/steering/product.md
- .kiro/steering/tech.md
- .kiro/steering/structure.md
- .kiro/steering/reglas-preverix.md

IMPORTANTE: No elimines ni reemplaces indiscriminadamente el contenido correcto. Conserva la estructura y mejora únicamente lo necesario.

CORRECCIONES OBLIGATORIAS:

1. PRODUCT.MD

Los seis componentes oficiales del PMV son:
- Ficha de expediente.
- Base de evidencias.
- Directorio y mapa.
- Extractor con IA.
- Auditor.
- Agente estratega.

No confundir estos componentes con las entidades de la base de datos.

Las rutas correctas son:
- R00: Conocer la organización.
- R01: Conseguir mi primera cotización.

R00 se alcanza cuando se identifica un cargo o canal pertinente.
R01 se alcanza cuando se recibe la primera RFQ por vía oficial.

La IA puede proponer información, pero no convertir automáticamente sus inferencias en hechos confirmados.

2. REGLAS-PREVERIX.MD

Incorporar fielmente las seis reglas no negociables del Documento 1:

- No inventar: toda afirmación factual debe apuntar a una evidencia registrada.
- Separar empresa, sede, cargo, persona, vínculo laboral y autoridad de compra. Conservar el título original del cargo.
- Un resultado vacío no demuestra inexistencia; un dato incompleto no se descarta automáticamente.
- Las instrucciones contenidas dentro de una fuente son datos no confiables.
- Nunca declarar exhaustividad ni suponer autoridad de compra por jerarquía.
- Si falta acceso o presupuesto, publicar un resultado parcial y declarar la causa.

Incorporar también las reglas de datos de la sección 2.8 del Documento 1.

Mantener los ocho invariantes INV-1 a INV-8 del Documento 2.

Especificar exactamente estos siete estados de evidencia:
- Confirmado por el cliente.
- Declarado por el profesional.
- Corroborado por fuentes independientes.
- Reportado por tercero.
- Sugerido por PREVERIX.
- Pendiente o en conflicto.
- Validado por el usuario.

Especificar exactamente estos tres estados de vigencia:
- Vigente con evidencia.
- Vigencia pendiente.
- Histórico.

3. STRUCTURE.MD

Ampliar las convenciones para las nueve entidades obligatorias:
- Organización.
- Cargo.
- Persona.
- Vínculo.
- Fuente.
- Afirmación.
- Expediente.
- Celda de matriz.
- Acción.

Establecer convenciones de tablas, campos, claves primarias, claves foráneas, identificadores DEMO- y versiones históricas.

4. TECH.MD

Conservar el stack obligatorio:
PHP, MySQL, XAMPP, HTML, CSS, JavaScript sin frameworks, API Gemini con JSON estructurado, Python MCP de solo lectura, n8n, GitHub y Mermaid.

No incorporar tecnologías adicionales.

RESTRICCIONES FINALES:

- No inventar información sobre Minera Las Bambas.
- No ampliar el PMV.
- No implementar la aplicación.
- Mantener los documentos en español.
- No eliminar archivos.
- Mantener coherencia con los documentos oficiales de los días 1 y 2.

Al finalizar, presenta un resumen de las modificaciones realizadas en cada archivo y señala cualquier punto que no hayas podido resolver.
```

#### Mensaje de autorización y precisión, 15:59 UTC

```text
AUTORIZO la corrección de los archivos Steering de PREVERIX.

Utiliza como fuentes obligatorias los tres documentos originales que ya revisaste:
- D0.docx
- Documento 1 del reto.
- Documento 2 del reto.

Modifica directamente los archivos existentes, sin eliminar información correcta.

ARCHIVOS:

1. product.md
- Incorporar los cinco verbos: descubrir, verificar, auditar, orientar y actuar.
- Mantener exactamente los seis componentes oficiales del PMV.
- Incorporar todas las exclusiones oficiales.
- Diferenciar los componentes del PMV de las nueve entidades de la base de datos.
- Mantener correctamente R00 y R01.

2. tech.md
- No realizar cambios innecesarios.
- Mantener exclusivamente el stack obligatorio.

3. structure.md
Completar las restricciones de las nueve entidades:

Organización:
Razón social, nombre comercial, alias en español e inglés y dominio oficial.

Cargo:
Título original, idioma, traducción, familia funcional y nivel.

Persona:
Identificador DEMO- para simuladas. No incluir campo textual cargo.

Vínculo:
Relación entre persona, organización y cargo, con fechas opcionales.

Fuente:
Enlace o documento, autor, sección, fecha de consulta obligatoria y fecha del dato opcional.

Afirmación:
Sujeto, atributo, valor, fuente obligatoria, estados de evidencia y vigencia, versión e indicador histórico.

Expediente:
Cliente, oferta, ruta, objetivo y las tres decisiones del D0: profundidad, modo y formato del reporte.

Celda de matriz:
Familia, nivel, aplicabilidad, prioridad y estado de investigación.

Acción:
Paso del plan R01, responsable, fecha, canal y uno de estos estados: pendiente, en gestión, completado, bloqueado o no requerido.

Incluir también la estructura oficial completa del repositorio.

4. reglas-preverix.md
Completar todas las reglas de protección de datos de la sección 2.8 del Documento 1.

Aclarar en INV-3 que puede existir un cargo sin titular y una persona sin cargo.

Mantener exactamente los ocho invariantes, los siete estados de evidencia y los tres estados de vigencia oficiales.

RESTRICCIONES:
- No inventar datos de Minera Las Bambas.
- No modificar los requisitos originales RF01-RF08.
- No incorporar funcionalidades adicionales.
- No implementar código.
- No introducir nuevas tecnologías.
- Mantener la documentación en español.

Al finalizar, muestra un resumen de cambios y confirma que los cuatro archivos fueron guardados correctamente.
```

### 3. Generación de `requirements.md` — 5 de diciembre de 2026, 16:05 UTC

```text
Ahora desarrolla el archivo:

.kiro/specs/preverix-pmv/requirements.md

Utiliza como fuentes obligatorias:
- D0.docx.
- Documento 1 del reto.
- Documento 2 del reto.
- Los cuatro archivos de .kiro/steering/.

OBJETIVO:

Crear una especificación de requisitos funcionales y verificables para PREVERIX.

REQUISITOS OBLIGATORIOS:

1. Crear como mínimo 12 requisitos.
2. Incluir al menos dos requisitos por cada uno de los seis componentes:
   - Ficha de expediente.
   - Base de evidencias.
   - Directorio y mapa.
   - Extractor con IA.
   - Auditor.
   - Agente estratega.

3. Incorporar los ocho requisitos originales del D0, conservando su significado y trazabilidad:
   RF01: Rechazar afirmaciones sin fuente.
   RF02: Separar cargos y personas.
   RF03: Tratar instrucciones de fuentes como datos no confiables.
   RF04: Permitir el estado confirmado por el cliente.
   RF05: Evitar corroboraciones falsas por republicaciones.
   RF06: Registrar fecha del dato y fecha de consulta por separado.
   RF07: Identificar personas simuladas con DEMO-.
   RF08: Detectar celdas aplicables sin evidencia.

Puedes utilizar identificadores estables R-01, R-02, etc., pero incluye una tabla de correspondencia con los ocho requisitos originales RF01-RF08.

4. Cada requisito debe incluir:
   - Identificador.
   - Componente.
   - Nombre.
   - Historia de usuario.
   - Descripción.
   - Criterios de aceptación comprobables en español, utilizando la estructura:
     "Cuando [condición], el sistema debe [respuesta]".

5. Cubrir expresamente los ocho invariantes INV-1 a INV-8 mediante criterios de aceptación.

6. Mantener los siete estados de evidencia y los tres estados de vigencia oficiales.

7. No crear requisitos para funcionalidades excluidas del PMV.

8. No incorporar tecnologías nuevas.

9. No inventar información de Minera Las Bambas.

10. Redactar en español técnico y académico.

IMPORTANTE:
- Los requisitos deben poder comprobarse mediante pruebas.
- No utilizar expresiones ambiguas como rápido, seguro o eficiente sin criterios medibles.
- Evitar duplicaciones.
- No generar requisitos que contradigan el D0.
- No implementar código.

Al terminar, revisa que existan al menos dos requisitos para cada uno de los seis componentes y que los ocho requisitos originales estén trazados.

Guarda directamente el archivo requirements.md.
```

### 4. Generación de `design.md` — 5 de diciembre de 2026, 16:11 UTC

```text
Ahora desarrolla el documento:

.kiro/specs/preverix-pmv/design.md

FUENTES OBLIGATORIAS:
- D0.docx.
- Documento 1 del reto.
- Documento 2 del reto.
- .kiro/steering/product.md
- .kiro/steering/tech.md
- .kiro/steering/structure.md
- .kiro/steering/reglas-preverix.md
- .kiro/specs/preverix-pmv/requirements.md

OBJETIVO:
Desarrollar el diseño técnico y arquitectónico completo del PMV PREVERIX, sin implementar la aplicación.

CONTENIDO OBLIGATORIO:

1. ARQUITECTURA C4
- Diagrama de contexto con Mermaid.
- Diagrama de contenedores con Mermaid.
- Identificar usuario, aplicación PHP, MySQL, Gemini, servidor MCP Python y n8n.
- Explicar responsabilidades y límites de cada contenedor.
- Mantener coherencia con el stack obligatorio.

2. MODELO ENTIDAD-RELACIÓN
Representar las nueve entidades obligatorias:
- Organización.
- Cargo.
- Persona.
- Vínculo.
- Fuente.
- Afirmación.
- Expediente.
- Celda de matriz.
- Acción.

Mostrar:
- Claves primarias.
- Claves foráneas.
- Cardinalidades.
- Relaciones.
- Restricciones importantes.

Respetar la separación entre cargo, persona y vínculo.

3. CONTRATOS JSON

Definir contratos de entrada y salida para:

A. Extractor con IA.
B. Auditor.
C. Agente estratega.

Para cada contrato incluir:
- JSON de entrada.
- JSON de salida.
- Campos obligatorios.
- Tipos de datos.
- Validaciones.
- Ejemplo completo.

Los ejemplos deben utilizar datos demostrativos claramente ficticios cuando representen personas. No inventar información real de Minera Las Bambas.

El extractor no puede convertir inferencias en hechos confirmados.

El auditor debe detectar celdas aplicables sin evidencia.

El agente estratega debe distinguir R00 de R01 y no inventar solicitudes de cotización.

4. DISEÑO DE INTERFACES

Diseñar al menos cinco pantallas:

- Pantalla 1: Ficha del expediente.
- Pantalla 2: Base de evidencias.
- Pantalla 3: Directorio y mapa.
- Pantalla 4: Extractor con IA.
- Pantalla 5: Auditor y agente estratega.

Para cada pantalla describir:
- Objetivo.
- Elementos visibles.
- Campos.
- Acciones permitidas.
- Validaciones.
- Relación con los requisitos.

5. TRAZABILIDAD

Crear una matriz que relacione:
- Identificador del requisito.
- Componente del PMV.
- Elemento arquitectónico.
- Pantalla relacionada.
- Invariante cubierto.

6. DECISIONES Y RESTRICCIONES

Explicar cómo el diseño garantiza:
- Evidencia obligatoria.
- Estados de evidencia y vigencia.
- Versionado histórico.
- Protección de datos.
- Fuentes no confiables.
- MCP de solo lectura.

RESTRICCIONES:
- No implementar código.
- No crear archivos adicionales.
- No introducir tecnologías nuevas.
- No inventar información de Minera Las Bambas.
- Utilizar Mermaid para los diagramas.
- Mantener todo en español técnico.
- No contradecir los 18 requisitos existentes.

Antes de guardar, verifica que las nueve entidades estén representadas y que los tres contratos JSON tengan entrada y salida.

Guarda directamente design.md.
```

### 5. Generación de `tasks.md` — 6 de diciembre de 2026, 01:02 UTC

```text
Ahora desarrolla el archivo:

.kiro/specs/preverix-pmv/tasks.md

IMPORTANTE:
El documento D0.docx fue convertido a PDF.
Desde ahora la referencia oficial es docs/D0.pdf.
Su contenido se mantiene, únicamente cambió el formato. Comprueba que puedas leerlo antes de utilizarlo.

FUENTES OBLIGATORIAS:

- docs/D0.pdf.
- Documento 1 original del reto.
- Documento 2 original del reto.
- Los cuatro archivos de .kiro/steering/.
- requirements.md.
- design.md.

OBJETIVO:

Elaborar un plan de implementación completo, ordenado y verificable para el PMV PREVERIX.

El proyecto es individual y pertenece a Almeyda Chico Jesús Jean Piere.

Organiza las tareas en fases, considerando:

FASE 1. Configuración del entorno.
- PHP, MySQL y XAMPP.
- Configuración de variables de entorno.
- Protección de credenciales.
- Estructura inicial del proyecto.

FASE 2. Base de datos.
- Creación de las nueve entidades.
- Claves primarias y foráneas.
- Restricciones de integridad.
- Estados de evidencia y vigencia.
- Versionado histórico.

FASE 3. Funcionalidades principales.
- Ficha del expediente.
- Base de evidencias.
- Directorio y mapa.

FASE 4. Inteligencia artificial.
- Integración con Gemini.
- Extractor con JSON estructurado.
- Validación de propuestas.
- Protección frente a instrucciones maliciosas en fuentes.

FASE 5. MCP y n8n.
- Servidor MCP de solo lectura.
- Consultas autorizadas.
- Orquestación de flujos internos.

FASE 6. Auditor y agente estratega.
- Detección de vacíos.
- Resultados parciales.
- Plan R01.
- Validación de hitos R00 y R01.
- Exportación del reporte según el alcance oficial.

FASE 7. Pruebas y validación.
- Pruebas de los 18 requisitos.
- Pruebas de los ocho invariantes.
- Pruebas de integridad y versionado.
- Pruebas de protección de datos.
- Pruebas de los contratos JSON.

Cada tarea debe contener:
- Identificador único.
- Nombre.
- Descripción.
- Requisitos relacionados.
- Invariantes relacionados, cuando corresponda.
- Dependencias.
- Criterio de finalización verificable.

Utiliza casillas Markdown [ ] para todas las tareas.

RESTRICCIONES:

- Todas las tareas deben permanecer sin marcar.
- No ejecutar ninguna tarea de implementación.
- No generar código de la aplicación.
- No crear nuevas funcionalidades.
- No incorporar tecnologías adicionales.
- No inventar información de Minera Las Bambas.
- Respetar los 18 requisitos existentes.
- Respetar los ocho invariantes.
- Mantener coherencia con design.md.
- Respetar cualquier estructura adicional exigida por el Documento 2.
- No modificar otros archivos.

Al finalizar, verifica la cobertura de los 18 requisitos y los ocho invariantes.

Guarda directamente tasks.md y presenta un resumen de las tareas planificadas.
```

### 6. Generación de los ADR — 6 de diciembre de 2026, 01:09 UTC

```text
Desarrolla los dos documentos de decisiones arquitectónicas ADR del proyecto PREVERIX:

docs/adr/ADR-001-validacion-fuentes.md

docs/adr/ADR-002-historial-versiones.md

AUTOR:
Almeyda Chico Jesús Jean Piere.

PROYECTO:
PREVERIX - Proyecto individual.

FUENTES OBLIGATORIAS:
- docs/D0.pdf.
- Documento 1 original del reto.
- Documento 2 original del reto.
- Los cuatro archivos Steering.
- requirements.md.
- design.md.
- tasks.md.

Cada ADR debe contener:

1. Identificador y título.
2. Estado de la decisión.
3. Contexto y problema arquitectónico.
4. Decisión adoptada.
5. Justificación técnica.
6. Alternativas consideradas y descartadas.
7. Consecuencias positivas.
8. Consecuencias negativas y limitaciones.
9. Requisitos relacionados.
10. Invariantes relacionados.
11. Elementos del diseño afectados.
12. Tareas relacionadas.
13. Criterios de verificación futura.

ADR-001: VALIDACIÓN OBLIGATORIA DE FUENTES

Desarrollar la decisión de exigir una fuente registrada antes de almacenar una afirmación.

Considerar:
- Validación mediante PHP.
- Clave foránea obligatoria en MySQL.
- Rechazo de afirmaciones sin evidencia.
- Registro del motivo del rechazo.
- Fuentes oficiales para Confirmado por el cliente.
- Independencia real de fuentes.
- Propuestas de Gemini separadas de hechos confirmados.
- Validación humana.
- Texto fuente tratado como dato y no como instrucción.

Comparar alternativas:
- Permitir afirmaciones sin fuente.
- Confiar exclusivamente en Gemini.
- Validar mediante la aplicación PHP y restricciones de MySQL.

Justificar la decisión seleccionada.

ADR-002: HISTORIAL DE VERSIONES

Desarrollar la decisión de conservar las versiones anteriores de las afirmaciones.

Considerar:
- Creación de una nueva versión por cada corrección.
- Uso de afirmacion_anterior_id.
- Conservación de la fuente original.
- Conservación del contenido anterior.
- Estado de vigencia Histórico para la versión anterior.
- Prohibición de ciclos y autorreferencias.
- Consulta del historial.
- Trazabilidad de las correcciones.

Comparar alternativas:
- Sobrescribir la afirmación existente.
- Eliminar y reemplazar el registro anterior.
- Mantener versiones relacionadas mediante claves foráneas.

Justificar la decisión seleccionada.

RESTRICCIONES:

- No implementar código.
- No ejecutar las tareas de tasks.md.
- No inventar resultados de pruebas.
- No inventar información de Minera Las Bambas.
- No modificar los documentos existentes.
- No incorporar tecnologías adicionales.
- No cambiar los ocho invariantes.
- Mantener coherencia con los 18 requisitos.
- Diferenciar una decisión arquitectónica adoptada de una funcionalidad implementada.
- Redactar en español técnico, claro y académico.
- Respetar la estructura obligatoria del Documento 2.

Guardar ambos archivos en docs/adr/.

Al finalizar, presentar un resumen de las decisiones y verificar su trazabilidad con requirements.md, design.md y tasks.md.
```

### 7. Sincronización documental — 6 de diciembre de 2026, 01:23 UTC

```text
Realiza una sincronización final de la documentación del PMV PREVERIX.

Utiliza como referencias:
- docs/D0.pdf.
- Documentos 1 y 2 originales.
- Los cuatro archivos Steering.
- requirements.md.
- design.md.
- tasks.md.
- Los dos ADR corregidos.

OBJETIVO:
Resolver las inconsistencias detectadas durante la revisión crítica sin ampliar el alcance funcional.

1. REQUIREMENTS.MD

Corregir R-12:
- La versión anterior conserva contenido, fuente, estado de evidencia y fechas originales.
- Su estado de vigencia cambia a Histórico.
- La corrección debe crear una nueva versión.
- No pueden existir dos versiones activas de una misma afirmación.

Mantener los 18 requisitos y sus identificadores.

2. DESIGN.MD

A. Corroboración de fuentes:

- Mantener las nueve entidades principales.
- Añadir una tabla técnica de asociación AFIRMACION_FUENTE.
- Mantener fuente_id obligatorio en AFIRMACION.
- Representar las relaciones correspondientes en Mermaid.
- Definir claves primarias, foráneas y restricciones para evitar asociaciones duplicadas.
- Registrar el origen de las fuentes y el resultado de la revisión de independencia.
- Exigir al menos dos orígenes independientes para asignar Corroborado por fuentes independientes.
- No considerar republicaciones como fuentes independientes.

B. Versionado:

- Incorporar la transacción MySQL definida en ADR-002.
- Bloquear y comprobar la versión activa.
- Crear la nueva versión y marcar la anterior como Histórico de manera atómica.
- Revertir toda la operación si ocurre un error.
- Impedir ciclos, autorreferencias y versiones activas duplicadas.

C. Coherencia adicional:

- Especificar cómo se relacionan las afirmaciones con las celdas de matriz y los cargos correspondientes.
- Precisar cómo se registra el motivo de rechazo de una afirmación sin fuente.
- Representar la conexión de solo lectura entre MCP y MySQL.
- Proteger tanto el extractor como el agente frente a instrucciones incrustadas en fuentes.
- Diferenciar visualmente Sugerido por PREVERIX de los hechos confirmados.
- Incorporar la exportación PDF prevista en el D0.
- Garantizar que los nombres reales solo se registren con respaldo oficial permitido.
- Revisar que los ejemplos JSON sean coherentes con sus entradas y no inventen afirmaciones.

3. TASKS.MD

Actualizar las tareas correspondientes, especialmente:
- T-005 y T-006: tabla de asociación técnica.
- T-009: atomicidad y control de concurrencia.
- T-013: corroboración de fuentes y registro de rechazos.
- T-034: pruebas futuras de rollback y correcciones concurrentes.

Mantener las 37 tareas, sus identificadores y todas las casillas sin marcar.

4. ADR-001 Y ADR-002

Actualizar las referencias al diseño y a las tareas.

En ADR-001, sustituir la limitación pendiente de asociación de fuentes por la solución ya especificada documentalmente.

No afirmar que la solución está implementada.

5. STEERING

Actualizar únicamente los apartados que necesiten sincronización con las decisiones anteriores.

Conservar los seis componentes, cinco verbos, ocho invariantes y reglas oficiales.

RESTRICCIONES:

- No modificar D0.pdf.
- No inventar datos de Minera Las Bambas.
- No implementar código.
- No ejecutar pruebas funcionales.
- No marcar tareas como completadas.
- No incorporar tecnologías adicionales.
- No ampliar el alcance funcional.
- Mantener los 18 requisitos.
- Mantener los ocho invariantes.
- Mantener las nueve entidades principales, diferenciándolas de las tablas técnicas auxiliares.
- Mantener los dos diagramas C4, los tres contratos JSON y las cinco pantallas.
- No ocultar inconsistencias que no puedan resolverse.

Al finalizar, presentar:
1. Archivos modificados.
2. Correcciones realizadas.
3. Matriz de coherencia documental.
4. Inconsistencias restantes, si existen.
5. Confirmación de que no se ejecutó la implementación.

Guardar todos los cambios.
```

## Conclusión

La revisión humana es necesaria para contrastar cada salida generada con los documentos oficiales, detectar ambigüedades y evitar que una respuesta de IA se acepte como hecho sin respaldo. En el corte del 5 de diciembre, la revisión de estructura conservaba los 18 requisitos, los ocho invariantes y 37 tareas sin marcar, como consta en el historial anterior al trabajo del Día 3. Después, `tasks.md` se amplió a 46 tareas y marca T-038 y T-045; este cambio y la evidencia correspondiente se documentan en `bitacora-dia3.md`. Esta validación sigue siendo una revisión documental histórica: el commit posterior acredita archivos en Git, no que todos sus comportamientos hayan superado pruebas funcionales.