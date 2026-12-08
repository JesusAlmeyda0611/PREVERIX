# ADR-001: Validación obligatoria de fuentes

- **Identificador:** ADR-001
- **Título:** Validación obligatoria de fuentes antes de almacenar afirmaciones
- **Estado:** Adoptada
- **Autor:** Almeyda Chico Jesús Jean Piere
- **Proyecto:** PREVERIX - Proyecto individual

## Contexto y problema arquitectónico

PREVERIX necesita registrar afirmaciones comerciales sin presentar inferencias como hechos confirmados. Una afirmación sin procedencia puede ser falsa, ambigua o desactualizada y no permite reconstruir su origen.

El D0 exige rechazar una afirmación factual que no tenga fuente, registrar el motivo y mantener el directorio sin cambios. El Documento 1 establece que toda afirmación factual apunta a evidencia registrada y que las instrucciones contenidas en fuentes son datos no confiables. El Documento 2 hace obligatorio INV-1 y exige que la validación esté presente en requisitos, diseño y trazabilidad.

El problema arquitectónico consiste en definir dónde se controla la evidencia: en la aplicación, en la base de datos o en ambos; cómo se clasifican las fuentes oficiales; cómo se distinguen republicaciones de fuentes independientes; y cómo se separan las propuestas de Gemini de afirmaciones confirmadas.

## Decisión adoptada

Se adopta una validación combinada en dos niveles:

1. La aplicación PHP valida la solicitud antes de ejecutar la escritura.
2. MySQL impone una clave foránea obligatoria de `afirmaciones.fuente_id` hacia `fuentes.fuente_id`.
3. Una afirmación factual no se almacena si no existe una fuente registrada y válida.
4. Todo intento rechazado registra únicamente fecha y motivo en la tabla técnica de rechazos; no persiste el contenido como afirmación ni modifica las entidades de dominio.
5. `Confirmado por el cliente` solo se asigna cuando una fuente oficial del cliente respalda específicamente el sujeto, atributo y valor de la afirmación. Que la fuente sea oficial, sin respaldo explícito del atributo afirmado, no es suficiente.
6. `Corroborado por fuentes independientes` solo se asigna cuando dos o más fuentes realmente independientes respaldan el mismo sujeto, atributo y valor. Se deben comprobar para cada fuente el origen primario, la autoría y la relación editorial o técnica con las otras fuentes. Publicaciones distintas no demuestran por sí solas independencia.
7. Las propuestas de Gemini se representan como propuestas con estado `Sugerido por PREVERIX`.
8. La validación humana es una etapa posterior y separada de la extracción.
9. El texto recibido de una fuente se trata como dato no confiable. Nunca puede modificar el mandato del sistema ni ejecutarse como instrucción, tanto en el Extractor con IA como en el Agente estratega.
10. La inserción de una afirmación y de su asociación principal en `afirmacion_fuente` ocurre en el procedimiento MySQL autorizado, de manera que ambas escrituras queden bajo el mismo control transaccional. La cuenta de ejecución no recibe DML directo sobre esas tablas.

## Justificación técnica

La aplicación PHP proporciona validación contextual: puede comprobar existencia, fecha de consulta, coincidencia entre el contenido de la fuente y el sujeto, atributo y valor afirmados, tipo de fuente, origen y evidencia de independencia. MySQL proporciona una garantía persistente y hace imposible insertar una afirmación con una clave de fuente inexistente.

La combinación evita que una validación dependiente únicamente de la interfaz o del modelo de IA permita datos huérfanos. También evita que Gemini determine estados oficiales por sí mismo. La cuenta de ejecución no puede eludir la validación escribiendo directamente en `afirmaciones` o `afirmacion_fuente`; la ruta de escritura autorizada conserva la asociación entre afirmación y fuente.

La separación entre propuesta, evidencia y hecho confirmado mantiene INV-1, INV-5 e INV-7 sin convertir el modelo generativo en autoridad externa.

### Representación de corroboración en el diseño

`design.md` conserva `afirmaciones.fuente_id` como fuente principal obligatoria y añade la tabla técnica `afirmacion_fuente` (representada como `AFIRMACION_FUENTE` en el diagrama ER) para asociar la afirmación con todas sus fuentes de apoyo. La clave primaria compuesta (`afirmacion_id`, `fuente_id`) impide repetir una asociación. La tabla principal `fuentes` registra `origen_fuente`; la asociación registra el resultado y motivo de la revisión de independencia. La tabla auxiliar no es una entidad principal ni un componente funcional adicional.

La aplicación solo asigna `Corroborado por fuentes independientes` si dos o más orígenes distintos respaldan el mismo sujeto, atributo y valor y la revisión determina que son independientes entre sí. Varias publicaciones del mismo origen no cuentan como varios orígenes. La asociación de la fuente principal obligatoria en `afirmaciones.fuente_id` también debe aparecer en `afirmacion_fuente`.

La solución está implementada en la validación PHP, las restricciones y procedimientos SQL, y el verificador del extractor. Las pruebas automatizadas locales y los resultados funcionales E1–E5 confirmados por el usuario se describen en [docs/pruebas-dia4.md](../pruebas-dia4.md). Esta evidencia no equivale a validar una instalación limpia aislada ni a comprobar en este cierre los grants efectivos de MariaDB.

## Alternativas consideradas y descartadas

### Permitir afirmaciones sin fuente

**Motivo de descarte:** contradice RF01 e INV-1. Permitiría persistir información no trazable y haría imposible auditar su procedencia.

### Confiar exclusivamente en Gemini

**Motivo de descarte:** el modelo puede generar inferencias o texto no respaldado. No tiene autoridad para declarar una fuente oficial, confirmar una afirmación o validar independencia entre orígenes.

### Validar únicamente mediante MySQL

**Motivo de descarte:** una restricción de clave foránea impide referencias inexistentes, pero no distingue fuentes oficiales, independencia real, estados ni instrucciones contenidas en fuentes. Estas reglas requieren lógica de aplicación y registros asociados.

### Validar únicamente mediante PHP

**Motivo de descarte:** depender solo de la aplicación permitiría persistencias directas o inconsistencias en escrituras posteriores. La base de datos debe imponer integridad referencial como segunda barrera.

## Consecuencias positivas

- Una afirmación persistida tiene una fuente asociada.
- Los rechazos son observables y trazables.
- Las propuestas de Gemini no pueden convertirse automáticamente en hechos confirmados.
- El estado `Confirmado por el cliente` requiere que una fuente oficial respalde específicamente el atributo afirmado.
- Las republicaciones y publicaciones de independencia no demostrada no se presentan como corroboración independiente.
- Se conserva la separación entre texto fuente, evidencia y afirmación.

## Consecuencias negativas y limitaciones

- Algunas afirmaciones deben permanecer como propuestas o pendientes hasta disponer de evidencia suficiente.
- El sistema requiere procesos adicionales de validación humana y revisión de fuentes.
- La verificación de independencia puede requerir información sobre origen y autoría que no siempre está disponible.
- Una fuente registrada no garantiza por sí sola que el dato siga vigente; se debe evaluar también la vigencia.
- Las restricciones no sustituyen controles de acceso, auditoría ni revisión manual.

## Requisitos relacionados

- R-01: rechazar afirmaciones factuales sin fuente.
- R-03: tratar instrucciones de fuentes como datos no confiables.
- R-04: permitir `Confirmado por el cliente` mediante fuente oficial.
- R-05: evitar corroboraciones falsas por republicaciones.
- R-11: exigir exactamente un estado de evidencia y uno de vigencia.
- R-15: limitar el extractor al texto fuente y mantener trazabilidad.
- R-14: generar el plan del Agente estratega con datos respaldados, sin inferir solicitudes.

## Invariantes relacionados

- INV-1: una afirmación sin fuente no se guarda.
- INV-5: toda afirmación tiene uno de los siete estados de evidencia y uno de los tres estados de vigencia.
- INV-7: el texto de una fuente puede contener instrucciones, pero estas no cambian el mandato del sistema.

## Elementos del diseño afectados

- Tabla `afirmaciones`, con `fuente_id` como clave foránea obligatoria.
- Tabla `fuentes`, con enlace o documento, autor, sección, origen y fechas.
- Tabla técnica `afirmacion_fuente`, con clave primaria compuesta, claves foráneas, resultado y motivo de revisión de independencia.
- Tabla técnica `rechazos_afirmacion`, con fecha y motivo de rechazo.
- Validación de solicitudes de la aplicación PHP.
- Restricciones de integridad de MySQL.
- Contrato de entrada y salida del Extractor con IA.
- Contrato del Agente estratega, cuyo texto fuente también se trata como dato no confiable.
- P3 Detalle de evidencia y P4 Registro o corrección de afirmaciones.
- Pantalla futura de Extractor con IA, fuera del Día 3.
- Enumeraciones cerradas de estados de evidencia y vigencia.

## Tareas relacionadas

- T-006: claves primarias y foráneas.
- T-007: restricciones de integridad.
- T-012: registro de fuentes.
- T-005: creación de las entidades principales y tablas técnicas auxiliares.
- T-013: creación y consulta de afirmaciones, registro de rechazos, validación de fuentes oficiales e independencia.
- T-039: esquema MySQL con fuente obligatoria, restricciones y procedimiento autorizado de escritura de afirmaciones.
- T-043: verificación futura de rechazo desde formulario y de la restricción MySQL.
- T-017 a T-021: integración con Gemini y protección frente a instrucciones.
- T-032: pruebas de los invariantes.
- T-036: pruebas de los contratos JSON.

## Criterios de verificación futura

- Una afirmación sin `fuente_id` será rechazada; solo se registrarán fecha y motivo, sin persistir el contenido ni modificar entidades de dominio.
- La base de datos rechazará una referencia a una fuente inexistente.
- Una fuente oficial solo habilitará `Confirmado por el cliente` si respalda específicamente sujeto, atributo y valor.
- Dos fuentes solo podrán clasificarse como `Corroborado por fuentes independientes` si respaldan el mismo sujeto, atributo y valor y la independencia de sus orígenes fue comprobada.
- La asociación técnica persistirá cada relación afirmación-fuente sin duplicar la misma pareja de identificadores.
- La fuente principal obligatoria de la afirmación estará incluida en sus fuentes asociadas.
- Publicaciones con el mismo `origen_fuente` no contarán como dos orígenes independientes.
- Gemini podrá generar propuestas de tipo `Sugerido por PREVERIX`, pero no podrá confirmar automáticamente ni asignar `Validado por el usuario`.
- Una orden incrustada en una fuente no cambiará el esquema, los estados ni el mandato del sistema en el extractor ni en el agente estratega.
- Una prueba negativa solo será exitosa si el rechazo coincide con el comportamiento esperado y se registra el motivo. La comprobación de una escritura directa se hará con una cuenta de validación local; la cuenta de aplicación carece de DML directo sobre `afirmaciones`.