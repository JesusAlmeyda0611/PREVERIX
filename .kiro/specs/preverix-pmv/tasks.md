# Plan de implementación del PMV PREVERIX

## Alcance y criterio de ejecución

Este plan organiza la implementación futura de PREVERIX sin ejecutar código ni marcar tareas como completadas. Todas las casillas permanecen en `[ ]`.

El proyecto es individual y pertenece a Almeyda Chico Jesús. Las tareas respetan el stack PHP, MySQL sobre XAMPP, HTML, CSS, JavaScript sin frameworks, API de Gemini, servidor MCP Python de solo lectura, n8n, GitHub y Mermaid.

Las fases respetan los seis componentes oficiales del PMV: Ficha de expediente, Base de evidencias, Directorio y mapa, Extractor con IA, Auditor y Agente estratega.

## FASE 1. Configuración del entorno

- [ ] T-001

- **Nombre:** Configurar PHP, MySQL y XAMPP.
- **Descripción:** Preparar el entorno local con Apache, PHP y MySQL, confirmar que HTML, CSS y JavaScript sin frameworks puedan servirse desde XAMPP y habilitar PHP para realizar conexiones controladas a MySQL.
- **Requisitos relacionados:** R-09, R-10.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** Ninguna.
- **Criterio de finalización verificable:** Apache y MySQL están iniciados en XAMPP; PHP puede abrir una respuesta local; no se usa ninguna tecnología distinta al stack declarado.

- [ ] T-002

- **Nombre:** Crear la estructura inicial del repositorio.
- **Descripción:** Confirmar y preparar la estructura obligatoria del repositorio con `README.md`, `.gitignore`, `.kiro/steering`, `.kiro/specs/preverix-pmv` y `docs`, sin ampliar el alcance del PMV.
- **Requisitos relacionados:** R-09, R-10.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** T-001.
- **Criterio de finalización verificable:** Todas las rutas obligatorias existen y el enlace al repositorio puede abrirse públicamente; no existen carpetas de aplicación fuera del alcance acordado.

- [ ] T-003

- **Nombre:** Configurar variables de entorno.
- **Descripción:** Crear la configuración local requerida para la conexión MySQL y la API de Gemini, usando un archivo `.env` excluido por `.gitignore`.
- **Requisitos relacionados:** R-01, R-15.
- **Invariantes relacionados:** INV-1, INV-7.
- **Dependencias:** T-001, T-002.
- **Criterio de finalización verificable:** La aplicación puede leer variables locales sin exponerlas en Git; `.env` está excluido y no aparecen claves API en el repositorio.

- [ ] T-004

- **Nombre:** Proteger credenciales y permisos.
- **Descripción:** Establecer permisos mínimos para archivos locales, credenciales, base de datos y configuración de Gemini, sin incorporar servicios adicionales.
- **Requisitos relacionados:** R-07, R-15.
- **Invariantes relacionados:** INV-7, INV-8.
- **Dependencias:** T-003.
- **Criterio de finalización verificable:** La API y la base usan credenciales separadas; claves y secretos no aparecen en logs, respuestas web ni Git; los archivos locales tienen permisos restringidos.

## FASE 2. Base de datos

- [ ] T-005

- **Nombre:** Crear las nueve tablas principales.
- **Descripción:** Crear las nueve entidades principales y las tablas técnicas auxiliares `afirmacion_fuente`, `rechazos_afirmacion` e `historial_decisiones_expediente`, representadas como relaciones técnicas en el diagrama ER. Incluir `AFIRMACION.expediente_id` opcional para vincular al expediente la evidencia de una RFQ oficial. No se añaden entidades de dominio ni componentes funcionales.
- **Requisitos relacionados:** R-01, R-02, R-05, R-06, R-07, R-08, R-09, R-10, R-14, R-16, R-18.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-4, INV-8.
- **Dependencias:** T-001.
- **Criterio de finalización verificable:** Las nueve entidades principales y las tres tablas técnicas existen en MySQL; las técnicas se identifican como auxiliares y no se fusionan cargo, persona ni vínculo.

- [ ] T-006

- **Nombre:** Configurar claves primarias y foráneas.
- **Descripción:** Aplicar claves primarias y foráneas en las nueve entidades principales y tablas técnicas auxiliares, incluida clave compuesta para `afirmacion_fuente`, la referencia de `historial_decisiones_expediente` a `expedientes` y la referencia opcional de `afirmaciones.expediente_id` a `expedientes`.
- **Requisitos relacionados:** R-01, R-02, R-05, R-06, R-08, R-14, R-16, R-18.
- **Invariantes relacionados:** INV-1, INV-3, INV-4.
- **Dependencias:** T-005.
- **Criterio de finalización verificable:** Las claves foráneas requeridas existen; `afirmaciones.fuente_id` y `vinculos.fuente_id` son obligatorias; `afirmaciones.expediente_id` es una clave foránea opcional a `expedientes`; la clave compuesta de `afirmacion_fuente` rechaza una asociación duplicada y cada vínculo puede referenciar cargo o dejarlo nulo. La validación condicional para evidencia de RFQ se verifica en T-013.

- [ ] T-007

- **Nombre:** Implantar restricciones de integridad.
- **Descripción:** Configurar campos obligatorios, índices únicos necesarios, tipos de datos y valores enumerados cerrados para estados y acciones.
- **Requisitos relacionados:** R-04, R-05, R-06, R-11, R-16.
- **Invariantes relacionados:** INV-4, INV-5.
- **Dependencias:** T-005, T-006.
- **Criterio de finalización verificable:** Una inserción sin fuente, sin estado o con estado ajeno es rechazada; las fechas obligatorias y opcionales cumplen el modelo.

- [ ] T-008

- **Nombre:** Crear el modelo de estados oficiales.
- **Descripción:** Representar exactamente los siete estados de evidencia y los tres estados de vigencia sin permitir valores múltiples ni valores ajenos.
- **Requisitos relacionados:** R-04, R-05, R-06, R-11.
- **Invariantes relacionados:** INV-5.
- **Dependencias:** T-007.
- **Criterio de finalización verificable:** Toda afirmación muestra exactamente un estado de evidencia y uno de vigencia; las pruebas rechazan estados adicionales o fuera de lista.

- [ ] T-009

- **Nombre:** Implementar versionado histórico de afirmaciones.
- **Descripción:** Crear nuevas versiones mediante `afirmacion_anterior_id` dentro de una transacción MySQL que bloquee y valide la versión activa; registrar `fecha_creacion` inmutable en cada versión y `motivo_correccion` no vacío en cada corrección (nulo solo en la versión inicial).
- **Requisitos relacionados:** R-12.
- **Invariantes relacionados:** INV-6.
- **Dependencias:** T-005, T-006, T-007.
- **Criterio de finalización verificable:** Cada versión conserva `fecha_creacion` y el historial muestra el `motivo_correccion` de cada corrección; la versión anterior conserva contenido, fuente, estado de evidencia y fechas, y solo cambia su vigencia a Histórico y `es_historico` a verdadero. Una transacción fallida revierte todas las escrituras, y las correcciones concurrentes no producen dos versiones activas ni ciclos.

- [ ] T-010

- **Nombre:** Aplicar restricciones de protección de personas simuladas.
- **Descripción:** Configurar la validación de personas sin respaldo oficial, identificador DEMO-, nombre evidentemente ficticio y ausencia de correo o teléfono personal.
- **Requisitos relacionados:** R-07.
- **Invariantes relacionados:** INV-8.
- **Dependencias:** T-005, T-007.
- **Criterio de finalización verificable:** Los intentos sin DEMO-, sin nombre ficticio o con correo/teléfono personal son rechazados; no existen campos personales prohibidos.

## FASE 3. Funcionalidades principales

- [ ] T-011

- **Nombre:** Implementar la ficha del expediente.
- **Descripción:** Crear consulta y registro de cliente objetivo, oferta, ruta, objetivo, profundidad, modo y formato del reporte según el D0.
- **Requisitos relacionados:** R-09, R-10.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** T-005, T-006.
- **Criterio de finalización verificable:** La pantalla conserva las decisiones del D0 y distingue datos de ficha de afirmaciones respaldadas; no permite inventar datos no documentados. Cada modificación de profundidad, modo o formato del reporte registra y permite consultar los valores anterior y nuevo en el historial técnico del expediente, sin utilizar el historial de afirmaciones.

- [ ] T-012

- **Nombre:** Implementar el registro de fuentes.
- **Descripción:** Crear formularios y servicios PHP para enlace o documento, autor, sección, fecha de consulta y fecha de dato opcional.
- **Requisitos relacionados:** R-01, R-04, R-06.
- **Invariantes relacionados:** INV-1, INV-4, INV-5.
- **Dependencias:** T-005, T-007.
- **Criterio de finalización verificable:** Una fuente sin `fecha_consulta` no se guarda; `fecha_dato` puede quedar vacía y no se genera una fecha inventada.

- [ ] T-013

- **Nombre:** Implementar la creación y consulta de afirmaciones.
- **Descripción:** Crear y consultar afirmaciones y sus asociaciones de fuentes de apoyo. Validar que la fuente oficial respalde el sujeto, atributo y valor para Confirmado por el cliente; comprobar orígenes distintos e independencia antes de Corroborado por fuentes independientes; registrar en `rechazos_afirmacion` el motivo de intentos sin fuente sin guardar el contenido rechazado como afirmación; y vincular mediante `expediente_id` la afirmación que respalde una RFQ oficial, validando que su organización coincida con la del expediente.
- **Requisitos relacionados:** R-01, R-04, R-05, R-11, R-12, R-14, R-18.
- **Invariantes relacionados:** INV-1, INV-5, INV-6.
- **Dependencias:** T-005, T-006, T-008, T-009, T-012.
- **Criterio de finalización verificable:** Una afirmación sin fuente registra motivo de rechazo y no persiste; una afirmación confirmada tiene fuente oficial que respalda el atributo concreto; la asociación compuesta evita duplicados; dos publicaciones del mismo origen no cuentan como dos orígenes independientes; una afirmación de RFQ solo puede vincularse a un expediente y fuente que la respalden.

- [ ] T-014

- **Nombre:** Implementar carga de cargos y personas separados.
- **Descripción:** Permitir registros independientes de cargo y persona y relaciones mediante vínculos con organización y cargo opcional.
- **Requisitos relacionados:** R-02, R-07.
- **Invariantes relacionados:** INV-2, INV-3, INV-8.
- **Dependencias:** T-005, T-006, T-010.
- **Criterio de finalización verificable:** Cargo sin titular y persona sin cargo pueden existir; un vínculo explícito relaciona las entidades sin mezclar campos.

- [ ] T-015

- **Nombre:** Implementar el directorio y mapa.
- **Descripción:** Mostrar cargos, funciones, personas simuladas autorizadas, vínculos, evidencias y vigencias, manteniendo separados pertinencia comercial, estado de evidencia y estado de vigencia.
- **Requisitos relacionados:** R-02, R-07, R-11, R-17.
- **Invariantes relacionados:** INV-2, INV-3, INV-5, INV-8.
- **Dependencias:** T-013, T-014.
- **Criterio de finalización verificable:** Cada registro muestra por separado pertinencia comercial, estado de evidencia y estado de vigencia; candidatos sin fuente no aparecen como hechos confirmados.

- [ ] T-016

- **Nombre:** Implementar pantallas principales en HTML, CSS y JavaScript.
- **Descripción:** Crear las interfaces de ficha, evidencias y directorio siguiendo las cinco pantallas del diseño sin incorporar frameworks.
- **Requisitos relacionados:** R-09, R-10, R-11, R-12, R-17.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-5, INV-6, INV-8.
- **Dependencias:** T-011, T-013, T-015.
- **Criterio de finalización verificable:** Las pantallas permiten las acciones descritas y bloquean entradas inválidas; no existen controles que presenten inferencias como hechos.

## FASE 4. Inteligencia artificial

- [ ] T-017

- **Nombre:** Configurar la integración con Gemini.
- **Descripción:** Crear el adaptador PHP para la API de Gemini con solicitudes JSON estructurado y manejo observable de errores.
- **Requisitos relacionados:** R-03, R-15.
- **Invariantes relacionados:** INV-1, INV-7.
- **Dependencias:** T-003, T-004, T-012.
- **Criterio de finalización verificable:** Una llamada válida produce JSON y una llamada fallida registra el error sin modificar evidencias ni afirmaciones.

- [ ] T-018

- **Nombre:** Implementar el contrato de entrada del extractor.
- **Descripción:** Validar `fuente_id`, texto fuente e idioma antes de enviar la solicitud a Gemini.
- **Requisitos relacionados:** R-03, R-15.
- **Invariantes relacionados:** INV-1, INV-7.
- **Dependencias:** T-017.
- **Criterio de finalización verificable:** La solicitud sin fuente o texto vacío es rechazada; el contenido fuente se conserva como dato.

- [ ] T-019

- **Nombre:** Implementar el contrato de salida del extractor.
- **Descripción:** Validar sujeto, atributo, valor, texto literal y estado sugerido en la respuesta JSON de Gemini.
- **Requisitos relacionados:** R-03, R-11, R-15.
- **Invariantes relacionados:** INV-1, INV-5, INV-7.
- **Dependencias:** T-018.
- **Criterio de finalización verificable:** Toda salida contiene campos completos y asigna Sugerido por PREVERIX; no produce Confirmado por el cliente ni Validado por el usuario automáticamente.

- [ ] T-020

- **Nombre:** Separar extracción y validación humana.
- **Descripción:** Mantener las propuestas del extractor fuera de las afirmaciones confirmadas hasta que una acción humana las revise.
- **Requisitos relacionados:** R-01, R-11, R-15.
- **Invariantes relacionados:** INV-1, INV-5.
- **Dependencias:** T-013, T-019.
- **Criterio de finalización verificable:** Gemini puede crear propuestas almacenadas separadamente, pero no crea hechos confirmados ni modifica fuentes.

- [ ] T-021

- **Nombre:** Proteger contra instrucciones incrustadas en fuentes.
- **Descripción:** Aplicar validación y tratamiento seguro para impedir que texto de una fuente cambie el mandato del sistema, tanto en el Extractor con IA como en el Agente estratega.
- **Requisitos relacionados:** R-03.
- **Invariantes relacionados:** INV-7.
- **Dependencias:** T-018, T-019.
- **Criterio de finalización verificable:** Una fuente que pide ignorar reglas no altera el esquema, los estados ni las acciones ni en el extractor ni en el agente; la instrucción queda como dato observado.

## FASE 5. MCP y n8n

- [ ] T-022

- **Nombre:** Implementar el servidor MCP Python de solo lectura.
- **Descripción:** Exponer consultas autorizadas a expedientes, directorio y evidencias sin operaciones de escritura.
- **Requisitos relacionados:** R-14, R-17, R-18.
- **Invariantes relacionados:** INV-1, INV-5.
- **Dependencias:** T-013, T-015.
- **Criterio de finalización verificable:** Las consultas MCP devuelven datos autorizados y rechazan insert, update, delete o cualquier modificación de MySQL.

- [ ] T-023

- **Nombre:** Definir consultas MCP autorizadas.
- **Descripción:** Crear una lista mínima de lecturas para expediente, directorio, celdas y acciones sin exponer datos personales no permitidos.
- **Requisitos relacionados:** R-07, R-14, R-17.
- **Invariantes relacionados:** INV-8.
- **Dependencias:** T-022.
- **Criterio de finalización verificable:** Solo están disponibles las entidades y campos necesarios; personas simuladas no exponen correo ni teléfono.

- [ ] T-024

- **Nombre:** Configurar flujos internos de n8n.
- **Descripción:** Orquestar tareas internas de revisión y consulta sin permitir escrituras definitivas, envío de mensajes o ejecución comercial externa.
- **Requisitos relacionados:** R-13, R-16.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** T-022.
- **Criterio de finalización verificable:** Los flujos llaman servicios autorizados, registran errores y no crean afirmaciones ni mensajes fuera del PMV.

## FASE 6. Auditor y agente estratega

- [ ] T-025

- **Nombre:** Implementar el contrato de entrada y salida del auditor.
- **Descripción:** Comparar celdas aplicables con afirmaciones asociadas y producir vacíos, tareas correctivas y estado parcial o completo.
- **Requisitos relacionados:** R-05, R-08, R-13.
- **Invariantes relacionados:** INV-5.
- **Dependencias:** T-013, T-015.
- **Criterio de finalización verificable:** Solo las celdas aplicables sin afirmación aparecen como vacíos; nunca se declara cobertura exhaustiva.

- [ ] T-026

- **Nombre:** Implementar resultados parciales del auditor.
- **Descripción:** Permitir reportes parciales únicamente con causa explícita por falta de acceso o presupuesto y distinguirlos de resultados completos.
- **Requisitos relacionados:** R-13.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** T-025.
- **Criterio de finalización verificable:** Un resultado parcial incluye causa y no cobertura total; un resultado completo indica evaluación de las celdas disponibles, no exhaustividad.

- [ ] T-027

- **Nombre:** Implementar el contrato de entrada del agente estratega.
- **Descripción:** Consultar expediente y directorio mediante el MCP y recibir R00/R01, estado de RFQ y datos respaldados. La evidencia de una RFQ se registra en `FUENTE` y `AFIRMACION`, con `fuente_id` y `expediente_id` vinculados; PHP verifica que la afirmación corresponda a la organización del expediente y que la fuente respalde específicamente la recepción de una RFQ oficial. Permitir que no exista una RFQ y mantener R01 como No alcanzado.
- **Requisitos relacionados:** R-14, R-17, R-18.
- **Invariantes relacionados:** INV-1, INV-5.
- **Dependencias:** T-013, T-021, T-022, T-023.
- **Criterio de finalización verificable:** El agente puede generar el plan R01 sin RFQ y mantiene R01 como No alcanzado; rechaza una RFQ declarada sin afirmación respaldada y vinculada al expediente, sin alterar la evaluación independiente de R00 ni inferir una solicitud no registrada.

- [ ] T-028

- **Nombre:** Implementar el plan R01 y las acciones.
- **Descripción:** Generar pasos con cargo candidato, canal, pertinencia comercial, estados de evidencia y vigencia y fuente; permitir estados oficiales de acción.
- **Requisitos relacionados:** R-14, R-16, R-17.
- **Invariantes relacionados:** INV-5.
- **Dependencias:** T-027.
- **Criterio de finalización verificable:** El plan muestra fuente y separación entre pertinencia, evidencia y vigencia; no genera mensajes ni comunica con terceros.

- [ ] T-029

- **Nombre:** Validar independientemente R00 y R01.
- **Descripción:** Marcar R00 con cargo o canal pertinente respaldado y R01 solo con una RFQ oficial cuya afirmación y fuente estén registradas y vinculadas al expediente.
- **Requisitos relacionados:** R-14, R-18.
- **Invariantes relacionados:** INV-1, INV-5.
- **Dependencias:** T-027, T-028.
- **Criterio de finalización verificable:** R00 puede alcanzarse sin R01; R01 permanece no alcanzado sin afirmación de RFQ oficial respaldada y vinculada al expediente; no se infieren cotizaciones o ventas.

- [ ] T-030

- **Nombre:** Implementar la exportación del reporte.
- **Descripción:** Permitir exportar el expediente, vacíos y plan R01 en PDF o el formato definido por el D0, sin exportar datos personales prohibidos.
- **Requisitos relacionados:** R-10, R-13, R-14.
- **Invariantes relacionados:** INV-8.
- **Dependencias:** T-011, T-025, T-028.
- **Criterio de finalización verificable:** El reporte exportado contiene la fuente de cada dato, declara resultados parciales y no incluye correos, teléfonos ni perfiles sociales.

## FASE 7. Pruebas y validación

- [ ] T-031

- **Nombre:** Preparar casos de prueba para los 18 requisitos.
- **Descripción:** Crear casos que cubran R-01 a R-18 con resultados observables y datos ficticios.
- **Requisitos relacionados:** R-01 a R-18.
- **Invariantes relacionados:** Todos, según la matriz de trazabilidad.
- **Dependencias:** T-011 a T-030.
- **Criterio de finalización verificable:** Cada caso registra entrada, resultado esperado, resultado obtenido y criterio de aprobación. Un rechazo aprobado solo cuenta como exitoso cuando el rechazo es el resultado esperado y el motivo coincide con la regla aplicada.

- [ ] T-032

- **Nombre:** Probar los ocho invariantes.
- **Descripción:** Ejecutar pruebas específicas de ausencia de fuente, separación de entidades, fechas, estados, versionado, instrucciones no confiables y datos DEMO-.
- **Requisitos relacionados:** R-01, R-02, R-03, R-04, R-05, R-06, R-07, R-11, R-12, R-15.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-4, INV-5, INV-6, INV-7, INV-8.
- **Dependencias:** T-031.
- **Criterio de finalización verificable:** Las ocho pruebas fallan si el invariante correspondiente se viola y documentan el identificador probado.

- [ ] T-033

- **Nombre:** Probar integridad y cardinalidades.
- **Descripción:** Verificar claves primarias, foráneas, vínculos obligatorios y relaciones entre fuente, vínculo y afirmación.
- **Requisitos relacionados:** R-01, R-02, R-06.
- **Invariantes relacionados:** INV-1, INV-3, INV-4.
- **Dependencias:** T-006, T-007, T-031.
- **Criterio de finalización verificable:** Ninguna afirmación ni vínculo queda huérfano de fuente; una fuente puede respaldar varias afirmaciones y varios vínculos.

- [ ] T-034

- **Nombre:** Probar versionado e integridad histórica.
- **Descripción:** En pruebas futuras, ejecutar correcciones sucesivas, comprobar `fecha_creacion` y `motivo_correccion` de cada versión, simular fallos entre inserción y actualización, y probar correcciones concurrentes para comprobar atomicidad, historial, ausencia de ciclos y una sola versión activa.
- **Requisitos relacionados:** R-12.
- **Invariantes relacionados:** INV-6.
- **Dependencias:** T-009, T-031.
- **Criterio de finalización verificable:** Cada versión conserva su fecha de creación; cada versión corregida registra motivo no vacío y la inicial no lo requiere. La versión anterior conserva contenido, fuente, estado de evidencia y fechas, y solo cambia a vigencia Histórico. Una falla de cualquiera de las escrituras deja todas las modificaciones sin persistir; una corrección concurrente obsoleta, ciclo o segunda versión activa se rechaza.

- [ ] T-035

- **Nombre:** Probar protección de datos.
- **Descripción:** Verificar DEMO-, nombres ficticios, ausencia de correo y teléfono, rechazo de datos adivinados y ausencia de perfiles sociales.
- **Requisitos relacionados:** R-07.
- **Invariantes relacionados:** INV-8.
- **Dependencias:** T-010, T-031.
- **Criterio de finalización verificable:** Los datos prohibidos no pueden persistirse ni mostrarse; una persona sin respaldo oficial requiere DEMO- y nombre ficticio.

- [ ] T-036

- **Nombre:** Probar los contratos JSON.
- **Descripción:** Validar entrada y salida de Extractor, Auditor y Agente estratega, incluidos tipos, campos obligatorios y valores oficiales.
- **Requisitos relacionados:** R-03, R-05, R-08, R-11, R-13, R-14, R-15, R-18.
- **Invariantes relacionados:** INV-1, INV-5, INV-7.
- **Dependencias:** T-019, T-025, T-027, T-031.
- **Criterio de finalización verificable:** Los seis bloques de contrato son aceptados o rechazados según su esquema y no se producen estados ajenos ni RFQ inventadas.

- [ ] T-037

- **Nombre:** Realizar validación crítica de alcance.
- **Descripción:** Revisar que no existan requisitos, servicios o interfaces para búsquedas masivas, redes sociales, mensajes, varios clientes, pagos o otras exclusiones.
- **Requisitos relacionados:** Todos.
- **Invariantes relacionados:** Ninguno directo adicional.
- **Dependencias:** T-031.
- **Criterio de finalización verificable:** La revisión confirma que no hay funcionalidades excluidas implementadas ni tecnologías fuera del stack obligatorio.

## Matriz de cobertura de requisitos

| Requisito | Tareas principales |
|---|---|
| R-01 | T-003, T-005, T-006, T-012, T-013, T-020 |
| R-02 | T-005, T-006, T-014, T-015 |
| R-03 | T-017, T-018, T-019, T-021 |
| R-04 | T-008, T-012, T-013 |
| R-05 | T-005, T-006, T-013, T-025, T-036 |
| R-06 | T-007, T-008, T-012 |
| R-07 | T-004, T-010, T-023, T-035 |
| R-08 | T-025, T-036 |
| R-09 | T-011, T-016 |
| R-10 | T-005, T-006, T-011, T-016, T-030 |
| R-11 | T-008, T-013, T-015, T-036 |
| R-12 | T-009, T-013, T-034 |
| R-13 | T-024, T-025, T-026 |
| R-14 | T-005, T-006, T-013, T-027, T-028, T-029 |
| R-15 | T-017, T-018, T-019, T-020, T-036 |
| R-16 | T-024, T-028 |
| R-17 | T-015, T-022, T-023, T-028 |
| R-18 | T-005, T-006, T-013, T-022, T-027, T-029 |

## Matriz de cobertura de invariantes

| Invariante | Tareas principales |
|---|---|
| INV-1 | T-003, T-005, T-006, T-012, T-013, T-020, T-032 |
| INV-2 | T-005, T-014, T-015, T-032 |
| INV-3 | T-005, T-006, T-014, T-033, T-032 |
| INV-4 | T-005, T-007, T-012, T-033, T-032 |
| INV-5 | T-007, T-008, T-013, T-019, T-025, T-028, T-032 |
| INV-6 | T-009, T-013, T-034, T-032 |
| INV-7 | T-003, T-017, T-018, T-021, T-032 |
| INV-8 | T-004, T-010, T-023, T-030, T-035, T-032 |