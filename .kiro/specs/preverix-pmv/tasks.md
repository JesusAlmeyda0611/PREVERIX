# Plan de implementación del PMV PREVERIX

## Alcance y criterio de ejecución

Este plan registra el estado de implementación de PREVERIX. Una casilla se marca únicamente cuando el criterio de finalización cuenta con evidencia suficiente; las casillas sin marcar permanecen pendientes o no verificadas.

## Estado actual de publicación

- La versión pública de InfinityFree permite consulta y escritura autenticada
  sobre datos DEMO.
- El propietario confirmó autenticación, extractor con Gemini,
  auditor/simulación A2, importación/aceptación R01 y visualización del reporte
  del plan N.º 1.
- El paquete usa PHP/PDO transaccional porque InfinityFree no admite
  procedimientos, triggers, roles ni privilegios administrativos.
- El modelo público es `gemini-3.5-flash-lite`.
- MCP y n8n permanecen locales.
- F5 continúa pendiente hasta verificar el recorrido continuo y la descarga PDF.

El proyecto es individual y pertenece a Almeyda Chico Jesús Jean Piere. Las tareas respetan el stack PHP, MySQL sobre XAMPP, HTML, CSS, JavaScript sin frameworks, API de Gemini, servidor MCP Python de solo lectura, n8n, GitHub y Mermaid.

Las fases respetan los seis componentes oficiales del PMV: Ficha de expediente, Base de evidencias, Directorio y mapa, Extractor con IA, Auditor y Agente estratega.

## Delimitación de tareas del Día 3

El trabajo exclusivo del Día 3 abarca T-001, T-002, T-005 a T-016 y las tareas específicas T-038 a T-046. Incluye la base MySQL, los datos semilla, la configuración segura local y cuatro pantallas: ficha, directorio, detalle de evidencia y registro/corrección de afirmaciones. No se conectan Gemini, MCP ni n8n. T-003, T-004 en lo referido a credenciales Gemini, y las fases 4 a 7 corresponden a fases posteriores. En esta revisión solo se marcan T-038 y T-045, respaldadas por la verificación de exclusiones/configuración y por la bitácora completa, respectivamente. Las demás tareas no se consideran completadas sin evidencia de todos sus criterios.

## FASE 1. Configuración del entorno

- [ ] T-001

- **Nombre:** Configurar PHP, MySQL y XAMPP.
- **Descripción:** Preparar el entorno local con Apache, PHP y MySQL, confirmar que HTML, CSS y JavaScript sin frameworks puedan servirse desde XAMPP y habilitar PHP/PDO para realizar conexiones controladas a MySQL. Verificar que la versión de MySQL aplique las restricciones CHECK requeridas.
- **Requisitos relacionados:** R-09, R-10.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** Ninguna.
- **Criterio de finalización verificable:** Apache y MySQL están iniciados en XAMPP; PHP puede abrir una respuesta local; se registra la versión MySQL y se confirma que aplica los `CHECK` requeridos; no se usa ninguna tecnología distinta al stack declarado.

- [ ] T-002

- **Nombre:** Crear la estructura inicial del repositorio.
- **Descripción:** Confirmar y preparar la estructura obligatoria del repositorio con `README.md`, `.gitignore`, `.kiro/steering`, `.kiro/specs/preverix-pmv` y `docs`, sin ampliar el alcance del PMV.
- **Requisitos relacionados:** R-09, R-10.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** T-001.
- **Criterio de finalización verificable:** Todas las rutas obligatorias existen y el enlace al repositorio puede abrirse públicamente; no existen carpetas de aplicación fuera del alcance acordado.

- [ ] T-003

- **Nombre:** Configurar variables de entorno.
- **Descripción:** Preparar, para una fase posterior, la configuración local requerida por Gemini usando un archivo `.env` excluido por `.gitignore`. La conexión local del Día 3 se documenta en T-038 mediante `app/config.example.php`; Gemini no se integra hoy.
- **Requisitos relacionados:** R-01, R-15.
- **Invariantes relacionados:** INV-1, INV-7.
- **Dependencias:** T-001, T-002.
- **Criterio de finalización verificable:** La aplicación puede leer variables locales sin exponerlas en Git; `.env` está excluido y no aparecen claves API en el repositorio.

- [ ] T-004

- **Nombre:** Proteger credenciales y permisos.
- **Descripción:** En fases posteriores, establecer permisos mínimos para archivos locales, credenciales y configuración de Gemini. Para las afirmaciones, la restricción de permisos MySQL de la aplicación se define y verifica en T-039 y T-043.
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
- **Descripción:** Aplicar claves primarias y foráneas en las nueve entidades principales y tablas técnicas auxiliares, incluida clave compuesta para `afirmacion_fuente`, la referencia de `historial_decisiones_expediente` a `expedientes`, la referencia opcional de `afirmaciones.expediente_id` a `expedientes` y la referencia de cargo real a su fuente oficial.
- **Requisitos relacionados:** R-01, R-02, R-05, R-06, R-08, R-14, R-16, R-18.
- **Invariantes relacionados:** INV-1, INV-3, INV-4.
- **Dependencias:** T-005.
- **Criterio de finalización verificable:** Las claves foráneas requeridas existen; `afirmaciones.fuente_id` y `vinculos.fuente_id` son obligatorias; `afirmaciones.expediente_id` es una clave foránea opcional a `expedientes`; la clave compuesta de `afirmacion_fuente` rechaza una asociación duplicada y cada vínculo puede referenciar cargo o dejarlo nulo. La validación condicional para evidencia de RFQ se verifica en T-013.

- [ ] T-007

- **Nombre:** Implantar restricciones de integridad.
- **Descripción:** Configurar campos obligatorios, índices únicos necesarios, tipos de datos y valores enumerados cerrados para estados y acciones. Incorporar restricciones MySQL para códigos DEMO- y validar que el servidor XAMPP aplique los CHECK.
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
- **Descripción:** Crear nuevas versiones consecutivas mediante `afirmacion_anterior_id` exclusivamente con el procedimiento MySQL `registrar_version_afirmacion` (`SQL SECURITY DEFINER`). El procedimiento ejecuta la transacción, bloquea y valida la versión activa, crea la asociación a la fuente y actualiza la anterior a Histórico. La cuenta de ejecución no tiene DML directo sobre `afirmaciones` ni `afirmacion_fuente`; se registran fecha inmutable y motivo no vacío en cada corrección.
- **Requisitos relacionados:** R-12.
- **Invariantes relacionados:** INV-6.
- **Dependencias:** T-005, T-006, T-007.
- **Criterio de finalización verificable:** Cada versión conserva `fecha_creacion` y el historial muestra el `motivo_correccion` de cada corrección; la versión anterior conserva contenido, fuente, estado de evidencia y fechas, y solo cambia su vigencia a Histórico y `es_historico` a verdadero. El usuario de aplicación no puede ejecutar DML directo en `afirmaciones` ni `afirmacion_fuente`; el procedimiento crea versiones y asociaciones, hace rollback ante error y rechaza ciclos, bifurcaciones y correcciones concurrentes obsoletas.

- [ ] T-010

- **Nombre:** Aplicar restricciones de protección de personas simuladas.
- **Descripción:** Configurar la validación de personas simuladas con identificador DEMO-, nombre evidentemente ficticio y ausencia de correo o teléfono personal. La regla de códigos simulados también aplica a cargos y fuentes conforme al diseño.
- **Requisitos relacionados:** R-07.
- **Invariantes relacionados:** INV-8.
- **Dependencias:** T-005, T-007.
- **Criterio de finalización verificable:** Los intentos sin DEMO-, sin nombre ficticio o con correo/teléfono personal son rechazados; no existen campos personales prohibidos.

## FASE 3. Funcionalidades principales

- [ ] T-011

- **Nombre:** Implementar la ficha del expediente.
- **Descripción:** Crear consulta y registro de cliente, país, oferta, ruta, objetivo, profundidad, modo y formato del reporte según el D0.
- **Requisitos relacionados:** R-09, R-10.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** T-005, T-006.
- **Criterio de finalización verificable:** Cliente, país, oferta y objetivo son obligatorios; la pantalla conserva las decisiones del D0 y distingue datos de ficha de afirmaciones respaldadas; no permite inventar datos no documentados. Cada modificación de profundidad, modo o formato del reporte registra y permite consultar los valores anterior y nuevo en el historial técnico del expediente, sin utilizar el historial de afirmaciones.

- [ ] T-012

- **Nombre:** Implementar el registro de fuentes.
- **Descripción:** Crear formularios y servicios PHP para enlace o documento, autor, sección, origen, fecha de consulta, fecha de dato opcional, naturaleza real/simulada y clasificación de evidencia como oficial del cliente, declaración profesional o tercero.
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
- **Descripción:** Permitir registros independientes de cargo y persona y relaciones mediante vínculos con organización y cargo opcional. Conservar título original, idioma y traducción opcional; una traducción ausente se almacena como NULL.
- **Requisitos relacionados:** R-02, R-07.
- **Invariantes relacionados:** INV-2, INV-3, INV-8.
- **Dependencias:** T-005, T-006, T-010.
- **Criterio de finalización verificable:** Cargo sin titular y persona sin cargo pueden existir; un vínculo explícito relaciona las entidades sin mezclar campos.

- [ ] T-015

- **Nombre:** Implementar el directorio y mapa.
- **Descripción:** Mostrar cargos, funciones, personas y vínculos, con filtros por familia, nivel, estado de evidencia y vigencia; distinguir pertinencia comercial y mostrar `Simulado` para los registros DEMO-.
- **Requisitos relacionados:** R-02, R-07, R-11, R-17.
- **Invariantes relacionados:** INV-2, INV-3, INV-5, INV-8.
- **Dependencias:** T-013, T-014.
- **Criterio de finalización verificable:** Cada registro muestra por separado pertinencia comercial, estado de evidencia y estado de vigencia; candidatos sin fuente no aparecen como hechos confirmados.

- [ ] T-016

- **Nombre:** Preparar la estructura visual común de la aplicación.
- **Descripción:** Preparar navegación, presentación compartida y estructura HTML/CSS/JavaScript sin frameworks para las pantallas del diseño. Las cuatro pantallas del Día 3 están en T-042; la pantalla de extracción del Día 4 se registra como tarea independiente.
- **Requisitos relacionados:** R-09, R-10, R-11, R-12, R-17.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-5, INV-6, INV-8.
- **Dependencias:** T-011, T-013, T-015.
- **Criterio de finalización verificable:** La estructura común puede alojar las cuatro pantallas del Día 3 sin incorporar interfaces de Gemini, MCP o n8n.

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
- **Descripción:** Validar fuente y texto fuente antes de enviar la solicitud; la salida respeta el contrato exacto del documento del Día 4.
- **Requisitos relacionados:** R-03, R-15.
- **Invariantes relacionados:** INV-1, INV-7.
- **Dependencias:** T-017.
- **Criterio de finalización verificable:** La solicitud sin fuente o texto vacío es rechazada; el contenido fuente se conserva como dato.

- [ ] T-019

- **Nombre:** Implementar el contrato de salida del extractor.
- **Descripción:** Validar exactamente dos campos raíz (`afirmaciones`, `instrucciones_detectadas`) y nueve campos por afirmación, sin `fuente_id`, estado sugerido ni campos adicionales en la salida del modelo.
- **Requisitos relacionados:** R-03, R-11, R-15.
- **Invariantes relacionados:** INV-1, INV-5, INV-7.
- **Dependencias:** T-018.
- **Criterio de finalización verificable:** Toda salida coincide con el esquema exacto; el modelo no asigna estados, los cuales se derivan mediante VR-1 a VR-8 en código determinista.

- [ ] T-020

- **Nombre:** Separar extracción y validación humana.
- **Descripción:** Mantener la salida del modelo como propuesta no confiable hasta que el verificador determinista compruebe fuente, literal, reglas VR e idempotencia. La confirmación DEMO autorizada es solo para los casos simulados aislados definidos en R-04.
- **Requisitos relacionados:** R-01, R-11, R-15.
- **Invariantes relacionados:** INV-1, INV-5.
- **Dependencias:** T-013, T-019.
- **Criterio de finalización verificable:** Gemini no define estados ni modifica datos; únicamente resultados aprobados por código se guardan mediante procedimiento transaccional y conservan la marca DEMO cuando corresponda.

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
- **Descripción:** Exponer consultas predefinidas `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`, sin operaciones de escritura ni SQL arbitrario.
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

- [x] T-025

- **Nombre:** Implementar el contrato de entrada y salida del auditor.
- **Descripción:** Comparar las nueve celdas con afirmaciones no históricas y sus cargos asociados; clasificar los cinco estados oficiales y producir motivos/tareas correctivas sin IA.
- **Requisitos relacionados:** R-05, R-08, R-13.
- **Invariantes relacionados:** INV-5.
- **Dependencias:** T-013, T-015.
- **Criterio de finalización verificable:** Las nueve celdas se clasifican con los estados del Documento 5; solo las celdas aplicables con `Sin evidencia`, `Solo sugerida` o `Evidencia parcial` aparecen como vacíos; las asociaciones de celda/cargo/naturaleza se validan y nunca se declara cobertura exhaustiva.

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

## TAREAS ESPECÍFICAS DEL DÍA 3

- [x] T-038

- **Nombre:** Preparar configuración de ejemplo y exclusiones locales.
- **Descripción:** Incorporar `app/config.example.php` sin credenciales, excluir `app/config.php` y configuraciones locales sensibles, y conservar versionado el archivo de ejemplo y `docs/D0.pdf`. Mantener excluido `docs/Reto-PREVERIX-Dia3.docx`.
- **Requisitos relacionados:** R-09.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** T-001, T-002.
- **Criterio de finalización verificable:** La configuración de ejemplo no contiene secretos y las reglas de Git excluyen configuración real sin excluir el ejemplo, el D0 ni los documentos Markdown obligatorios.

- [ ] T-039

- **Nombre:** Generar el esquema MySQL del Día 3.
- **Descripción:** Crear `database/schema.sql` conforme al diseño, con nueve entidades principales y sus tablas auxiliares ya especificadas, claves, restricciones y procedimiento `registrar_version_afirmacion`. Hacer cumplir en MySQL INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8; no agregar tablas ni campos que no estén en `design.md`.
- **Requisitos relacionados:** R-01, R-02, R-04, R-05, R-06, R-07, R-09, R-11 y R-12.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8.
- **Dependencias:** T-005, T-006, T-007, T-008, T-009, T-010, T-038.
- **Criterio de finalización verificable:** El esquema se puede importar en la versión MySQL de XAMPP y aplica las restricciones exigidas. La cuenta de aplicación carece de DML directo sobre `afirmaciones` y `afirmacion_fuente`; solo ejecuta el procedimiento autorizado para escribir ambas. La compatibilidad y aplicación efectiva de `CHECK` queda verificada.

- [ ] T-040

- **Nombre:** Generar los datos semilla autorizados.
- **Descripción:** Crear `database/seed.sql` con los mínimos y condiciones de la sección 3.3 de `design.md`. Usar únicamente información oficial de la organización con enlace y fecha verificados; todo cargo, persona o fuente no respaldado por origen oficial real será simulado con código DEMO-. No inventar fuentes ni hechos y no crear personas reales.
- **Requisitos relacionados:** R-01, R-02, R-04, R-05, R-06, R-07, R-09, R-11, R-12, R-16 y R-17.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8.
- **Dependencias:** T-039, T-012, T-014.
- **Criterio de finalización verificable:** El seed carga los mínimos establecidos sin alterar fuentes oficiales; afirmaciones de personas simuladas apuntan a fuentes simuladas, y toda afirmación factual tiene fuente.

- [ ] T-041

- **Nombre:** Verificar cantidades y condiciones de datos semilla.
- **Descripción:** Comprobar en la base local los mínimos de organización, fuentes, cargos, personas, vínculos, afirmaciones, celdas, expediente y acciones descritos en el diseño, además de todas sus condiciones asociadas.
- **Requisitos relacionados:** R-01, R-02, R-04, R-05, R-06, R-07, R-08, R-09, R-11, R-12 y R-16.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8.
- **Dependencias:** T-039, T-040.
- **Criterio de finalización verificable:** Se verifican todos los conteos y condiciones de `design.md`, incluidas tres fuentes oficiales reales con enlace y fecha, tres afirmaciones de la organización respaldadas por esas fuentes, estados cubiertos, versión corregida, personas ficticias DEMO- con fuentes simuladas, dos cargos sin titular, dos personas sin cargo, seis acciones pendientes y nueve celdas de la sección F del D0.

- [ ] T-042

- **Nombre:** Implementar las cuatro pantallas del Día 3.
- **Descripción:** Implementar con PHP/PDO, HTML, CSS y JavaScript sin frameworks, usando sentencias preparadas y sin concatenar entrada de usuario: P1 ficha de expediente; P2 directorio con filtros; P3 detalle de evidencia y afirmaciones atributo por atributo; P4 registro o corrección de afirmaciones. No implementar IA, MCP ni n8n.
- **Requisitos relacionados:** R-01, R-02, R-04, R-05, R-06, R-07, R-09, R-10, R-11, R-12 y R-17.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8.
- **Dependencias:** T-011, T-013, T-014, T-015, T-016, T-038, T-039, T-040.
- **Criterio de finalización verificable:** P1 valida cliente, país, oferta y objetivo; P2 filtra por familia, nivel, evidencia y vigencia y distingue Simulado/Sugerido; P3 muestra fuente, fechas, títulos separados e historial; P4 exige fuente y corrige mediante versión nueva, dejando la anterior histórica.

- [ ] T-043

- **Nombre:** Ejecutar las cinco pruebas en vivo del Día 3.
- **Descripción:** Ejecutar y documentar V1 a V5 conforme al Documento del Día 3: rechazo de afirmación sin fuente desde P4 y por INSERT directo; visualización separada de título original/traducción; cargo sin titular y persona sin cargo; corrección con versión vigente e histórica; contraste visual Confirmado por el cliente/Sugerido por PREVERIX y etiqueta DEMO-.
- **Requisitos relacionados:** R-01, R-02, R-04, R-07, R-11 y R-12.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-5, INV-6 e INV-8.
- **Dependencias:** T-039, T-040, T-041, T-042.
- **Criterio de finalización verificable:** Cada prueba produce el resultado esperado y queda documentada. V1 demuestra rechazo desde P4 y error de NOT NULL en una cuenta local de validación con INSERT, y confirma que el directorio no cambia. V1 distingue esa cuenta de validación de la cuenta limitada de aplicación. La bitácora registra V1–V5 como ejecutadas según resultados reportados; la tarea sigue pendiente porque el paquete del repositorio no acredita todos los detalles del criterio, incluida la captura de V1, la separación de cuentas y que el directorio no cambió.

- [ ] T-044

- **Nombre:** Documentar instalación reproducible en README.
- **Descripción:** Actualizar `README.md` con el procedimiento local de XAMPP: importar `schema.sql` y `seed.sql`, copiar `config.example.php` a configuración local excluida y abrir la dirección local de la aplicación.
- **Requisitos relacionados:** R-09.
- **Invariantes relacionados:** Ninguno directo.
- **Dependencias:** T-038, T-039, T-040, T-042.
- **Criterio de finalización verificable:** Una persona puede reproducir la instalación siguiendo el README, sin exponer credenciales ni depender de Gemini, MCP o n8n en el Día 3.

- [x] T-045

- **Nombre:** Completar la bitácora del Día 3.
- **Descripción:** Crear `docs/bitacora-dia3.md` con los cinco bloques exigidos: prompts literales y herramienta; tres explicaciones propias de código/SQL e invariantes; estado de tareas; enmiendas del diseño; y fuentes oficiales con enlace, fecha de consulta y dato respaldado.
- **Requisitos relacionados:** R-01, R-02, R-04, R-05, R-06, R-07 y R-12.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-4, INV-5, INV-6, INV-7 e INV-8.
- **Dependencias:** T-039, T-040, T-041, T-042, T-043.
- **Criterio de finalización verificable:** Los cinco bloques reflejan únicamente prompts, fuentes y trabajo efectivamente realizado; no se inventan citas, resultados ni tareas completadas.

- [ ] T-046

- **Nombre:** Preparar el video demostrativo del Día 3.
- **Descripción:** Preparar una grabación de pantalla de la aplicación funcionando, con voz, sin diapositivas y duración máxima de tres minutos, que muestre P1, P2 con V3/V5, P3 con V2, V1 y V4 según la pauta oficial.
- **Requisitos relacionados:** R-01, R-02, R-04, R-07, R-09 y R-12.
- **Invariantes relacionados:** INV-1, INV-2, INV-3, INV-5, INV-6 e INV-8.
- **Dependencias:** T-043, T-044, T-045.
- **Criterio de finalización verificable:** La grabación muestra la aplicación real y las cinco pruebas dentro de tres minutos; preparar el material no equivale a publicar o entregar el video.

## FASE 8. Preparación e implementación del Día 4

Las tareas de esta fase se evalúan individualmente contra sus criterios verificables. El extractor, el verificador y el servidor MCP están implementados; los resultados E1–E5 fueron confirmados por el usuario y están documentados en `docs/pruebas-dia4.md`. La instalación nueva de schema, seed y fuentes se verificó en MariaDB 10.4.32 aislada (T-056). T-054 permanece pendiente de evidencia reproducible de E1–E5 y T-055 corresponde a una actualización desde Día 3 que no se aplicó. La prueba aislada no certifica el estado de la base activa ni las transacciones/concurrencia de la persistencia.

- [ ] T-047

- **Nombre:** Actualizar contratos y arquitectura del Día 4.
- **Descripción:** Alinear steering y especificaciones con el contrato JSON exacto, VR-1 a VR-8, pantalla de extracción, persistencia transaccional y MCP de solo lectura, preservando requisitos, invariantes y los seis componentes.
- **Requisitos relacionados:** R-03, R-04, R-07, R-15.
- **Invariantes relacionados:** INV-1 a INV-8.
- **Dependencias:** Ninguna.
- **Criterio de finalización verificable:** Contratos, diagramas, reglas y decisión de clasificación de fuentes son coherentes y no afirman integraciones o pruebas aún no realizadas.

- [ ] T-048

- **Nombre:** Preparar migración y fuentes del Día 4.
- **Descripción:** Ampliar esquema de forma aditiva para clasificar fuentes independientemente de su naturaleza, conservar trazabilidad literal, inferencias, vacantes, descartes VR e idempotencia. Preparar solo las tres fuentes DEMO-F-A, DEMO-F-B y DEMO-F-C.
- **Requisitos relacionados:** R-01, R-02, R-04, R-06, R-07, R-12, R-15.
- **Invariantes relacionados:** INV-1 a INV-8.
- **Dependencias:** T-047.
- **Criterio de finalización verificable:** La migración no elimina ni sobrescribe tablas, afirmaciones, correcciones o versiones; los scripts son compatibles con MariaDB 10.4.32; fuentes de Día 4 no incluyen afirmaciones anticipadas y tienen identificadores generados por la base.

- [ ] T-049

- **Nombre:** Implementar persistencia transaccional de extracción.
- **Descripción:** Implementar procedimientos de verificación/persistencia con permisos mínimos, creación atómica de entidades, relaciones, afirmaciones y su trazabilidad. P4 continúa corrigiendo mediante `registrar_version_afirmacion`.
- **Requisitos relacionados:** R-01, R-02, R-04, R-12, R-15.
- **Invariantes relacionados:** INV-1 a INV-6, INV-8.
- **Dependencias:** T-048.
- **Criterio de finalización verificable:** Un error revierte el lote de una afirmación; ejecuciones repetidas de sujeto, atributo, valor y fuente no crean duplicados; la cuenta PHP carece de DML directo sobre `afirmaciones` y `afirmacion_fuente`.

- [ ] T-050

- **Nombre:** Redactar prompt extractor del estudiante.
- **Descripción:** El estudiante redacta y versiona `extractor_v1.md` a partir del documento oficial; no se genera automáticamente como parte de PREVERIX.
- **Requisitos relacionados:** R-03, R-15.
- **Invariantes relacionados:** INV-7.
- **Dependencias:** T-047.
- **Criterio de finalización verificable:** Prompt redactado por el estudiante solicita exclusivamente el contrato oficial y trata el texto fuente como dato no confiable.

- [ ] T-051

- **Nombre:** Integrar extractor y pantalla de extracción.
- **Descripción:** Crear la pantalla del cuarto componente, integrar API Gemini mediante JSON estructurado, mostrar errores y permitir un solo reintento por esquema inválido.
- **Requisitos relacionados:** R-03, R-15.
- **Invariantes relacionados:** INV-1, INV-7.
- **Dependencias:** T-049, T-050.
- **Criterio de finalización verificable:** La pantalla muestra fuente, salida validada, instrucciones detectadas y marcas DEMO; no presenta resultados de Gemini como hechos ni continúa si el segundo intento falla.

- [ ] T-052

- **Nombre:** Implementar verificador determinista VR.
- **Descripción:** Implementar las ocho reglas VR-1 a VR-8 en PHP antes de persistir, incluidos validación exacta del JSON, literal, traducción, estados, separación de entidades, inyecciones, vacantes y clasificación simulada.
- **Requisitos relacionados:** R-01, R-02, R-03, R-04, R-07, R-15.
- **Invariantes relacionados:** INV-1 a INV-8.
- **Dependencias:** T-047, T-049, T-051.
- **Criterio de finalización verificable:** Cada regla tiene casos positivos y negativos; ningún estado ni persistencia depende de una decisión del modelo.

- [ ] T-053

- **Nombre:** Implementar servidor MCP de solo lectura.
- **Descripción:** Implementar servidor Python con cuenta separada de `root` y PHP, privilegio SELECT y únicamente las herramientas `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`.
- **Requisitos relacionados:** R-14, R-17, R-18.
- **Invariantes relacionados:** INV-1, INV-5, INV-8.
- **Dependencias:** T-048.
- **Criterio de finalización verificable:** La cuenta no escribe y el servidor no acepta SQL arbitrario; los resultados distinguen fuentes y entidades simuladas.

- [ ] T-054

- **Nombre:** Ejecutar y documentar pruebas E1-E5.
- **Descripción:** Ejecutar cada prueba oficial con las fuentes del Día 4 en un entorno autorizado y registrar evidencia reproducible, límites y resultados sin inventar observaciones.
- **Requisitos relacionados:** R-01, R-02, R-03, R-04, R-07, R-15.
- **Invariantes relacionados:** INV-1 a INV-8.
- **Dependencias:** T-051, T-052, T-053.
- **Criterio de finalización verificable:** E1-E5 se documentan individualmente con resultado, evidencia y criterio de aceptación; la fuente del resultado y los límites de reproducción quedan explícitos. Los resultados finales se confirmaron por el usuario y están descritos en `docs/pruebas-dia4.md`; no se conservan capturas/logs originales en el repositorio, por lo que la tarea permanece sin marcar hasta adjuntar evidencia reproducible.

- [ ] T-055

- **Nombre:** Aplicar migración con respaldo y autorización.
- **Descripción:** Aplicar la migración aditiva a la base autorizada solo después de respaldo verificable y autorización expresa; no volver a importar seed ni eliminar/recrear la base.
- **Requisitos relacionados:** R-01, R-04, R-12, R-15.
- **Invariantes relacionados:** INV-1, INV-4, INV-6.
- **Dependencias:** T-048.
- **Criterio de finalización verificable:** Se conserva el historial previo, se valida el esquema resultante y se registra evidencia antes/después; esta tarea no está realizada por el mero hecho de crear el archivo SQL.

- [x] T-056

- **Nombre:** Validar instalación limpia aislada en MariaDB 10.4.32.
- **Descripción:** Inicializar un datadir independiente y una instancia local separada de la instancia activa que contiene `preverix_db`; importar en orden `schema.sql`, `seed.sql` y `fuentes_dia4.sql`, sin ejecutar migraciones ni borrar la base temporal.
- **Requisitos relacionados:** R-01, R-02, R-09, R-12 y R-15.
- **Invariantes relacionados:** INV-1 a INV-8.
- **Dependencias:** T-039, T-040, T-048 y T-049.
- **Criterio de finalización verificable:** Las tres importaciones terminan correctamente en MariaDB 10.4.32; existen 14 tablas, ocho triggers y tres procedimientos; la organización real queda como ID 1, la DEMO canónica como ID 2 sin duplicados; la consulta de P1 devuelve 15 afirmaciones activas con fuente real y cero cargos, personas o vínculos reales para el seed. Se verifican los grants de roles de aplicación/MCP y se detiene la instancia aislada. No acredita la ejecución de migraciones ni el estado de cuentas de la base activa.

## Alcance implementado del Día 5

- [x] T-057

- **Nombre:** Implementar mapa dinámico familia × nivel.
- **Descripción:** Presentar las nueve celdas existentes con color por estado, conteos de cargos/afirmaciones, selección de expediente real o DEMO y acceso P3 a la evidencia.
- **Requisitos relacionados:** R-08, R-13.
- **Invariantes relacionados:** INV-5, INV-8.
- **Dependencias:** T-025.
- **Criterio de finalización verificable:** El módulo implementa la matriz 3 × 3 y la navegación la enlaza; los históricos se excluyen y no se mezclan registros de naturaleza distinta. La verificación en navegador con MariaDB queda pendiente porque la conexión local no estuvo disponible.

- [x] T-058

- **Nombre:** Probar estados y separación del auditor.
- **Descripción:** Añadir pruebas aisladas con SQLite en memoria para los cinco estados, el cierre obligatorio, tareas D0, exclusión histórica y aislamiento real/DEMO.
- **Requisitos relacionados:** R-08, R-13.
- **Invariantes relacionados:** INV-1, INV-5, INV-8.
- **Dependencias:** T-025, T-057.
- **Criterio de finalización verificable:** `tests/php/auditor_vacios_test.php` valida los casos y no se conecta a MariaDB. La interacción visual en navegador y la evaluación de resultados parciales por falta de acceso/presupuesto no forman parte de esta prueba ni del alcance implementado.

- [x] T-059

- **Nombre:** Verificar el mapa en navegador con la base local.
- **Descripción:** Iniciar el entorno local, cargar `page=auditoria`, revisar los nueve estados/conteos y abrir una evidencia P3 desde una celda con cargo.
- **Requisitos relacionados:** R-08, R-13.
- **Invariantes relacionados:** INV-5, INV-8.
- **Dependencias:** T-057.
- **Criterio de finalización verificable:** La matriz renderiza con datos de un expediente, mantiene las etiquetas DEMO y los enlaces P3 corresponden a la organización seleccionada. El usuario confirmó previamente la visualización de nueve celdas, motivos y tareas, la selección de celdas y el aislamiento REAL/DEMO; no se repitió esta comprobación.

- [x] T-060

- **Nombre:** Añadir herramientas MCP de auditoría y expediente.
- **Descripción:** Implementar `ver_vacios` y `ver_expediente` para un expediente seleccionado, reutilizando la cuenta de solo lectura y sin sintetizar evidencia ni acciones.
- **Requisitos relacionados:** R-07, R-08, R-13, R-14, R-17, R-18.
- **Invariantes relacionados:** INV-1, INV-5, INV-8.
- **Dependencias:** T-022, T-023, T-025, T-057, T-058.
- **Criterio de finalización verificable:** `ver_vacios` reproduce estados y tareas D0 de `AuditorVacios.php`, excluye históricos y separa REAL/DEMO; `ver_expediente` devuelve las acciones base o las del plan aceptado más reciente. Las pruebas Python comprueban paridad, frase de cierre y grants SELECT-only. Las migraciones de permisos quedan preparadas para ejecución administrativa, pero no se aplican durante esta tarea.

- [x] T-061

- **Nombre:** Implementar estratega R01 por Ruta B.
- **Descripción:** Importar el JSON propuesto desde Copilot, validar determinísticamente su contrato, hitos, citas, asociación a evidencia, vigencia, naturaleza y vacíos, permitir previsualización y aceptación humana, persistir las acciones como `Pendiente` en una transacción y presentar un reporte R01 imprimible.
- **Requisitos relacionados:** R-14, R-16, R-17, R-18.
- **Invariantes relacionados:** INV-1, INV-5, INV-6, INV-7, INV-8.
- **Dependencias:** T-057, T-060.
- **Criterio de finalización verificable:** El prompt documenta el contrato del Documento 5 y sus límites; el agente MCP no escribe; PHP rechaza evidencia histórica, referencias ajenas, estados y naturalezas incompatibles, vacíos distintos y acciones no verificables. La aceptación confirmada guarda el plan y sus acciones atómicamente como `Pendiente`. Las pruebas cubren validación positiva/negativa, persistencia y rollback. Evidencia de cierre: 8 pruebas PHP y 15 Python superadas; una consulta SELECT confirmó el plan #1 aceptado y seis acciones `Pendiente`; `docs/reporte-r01.pdf` contiene el reporte imprimible. La ejecución del workflow n8n no pertenece a T-061 y sigue pendiente de evidencia en A5.

## Matriz de cobertura de requisitos

| Requisito | Tareas principales |
|---|---|
| R-01 | T-005, T-006, T-012, T-013, T-039, T-040, T-042, T-043, T-056 |
| R-02 | T-005, T-006, T-014, T-015, T-039, T-040, T-042, T-043, T-056 |
| R-03 | T-017, T-018, T-019, T-021, T-047, T-050, T-051, T-052 |
| R-04 | T-008, T-012, T-013, T-040, T-042, T-043, T-047, T-048, T-049, T-052 |
| R-05 | T-005, T-006, T-013, T-025, T-036, T-039, T-040 |
| R-06 | T-007, T-008, T-012, T-039, T-040, T-042 |
| R-07 | T-010, T-023, T-035, T-039, T-040, T-042, T-043, T-060 |
| R-08 | T-025, T-036, T-060 |
| R-09 | T-011, T-016, T-038, T-042, T-044, T-056 |
| R-10 | T-005, T-006, T-011, T-016, T-030 |
| R-11 | T-008, T-013, T-015, T-036, T-039, T-042, T-043 |
| R-12 | T-009, T-013, T-034, T-039, T-042, T-043, T-056 |
| R-13 | T-024, T-025, T-026, T-060 |
| R-14 | T-005, T-006, T-013, T-027, T-028, T-029, T-060, T-061 |
| R-15 | T-017, T-018, T-019, T-020, T-036, T-047, T-048, T-049, T-050, T-051, T-052, T-054, T-056 |
| R-16 | T-024, T-028, T-040, T-061 |
| R-17 | T-015, T-022, T-023, T-028, T-042, T-060, T-061 |
| R-18 | T-005, T-006, T-013, T-022, T-027, T-029, T-060, T-061 |

## Matriz de cobertura de invariantes

| Invariante | Tareas principales |
|---|---|
| INV-1 | T-005, T-006, T-012, T-013, T-020, T-032, T-039, T-043, T-061 |
| INV-2 | T-005, T-014, T-015, T-032, T-039, T-042, T-043 |
| INV-3 | T-005, T-006, T-014, T-033, T-032, T-039, T-043 |
| INV-4 | T-005, T-007, T-012, T-033, T-032, T-039, T-043 |
| INV-5 | T-007, T-008, T-013, T-019, T-025, T-028, T-032, T-039, T-043, T-061 |
| INV-6 | T-009, T-013, T-034, T-032, T-039, T-043, T-061 |
| INV-7 | T-003, T-017, T-018, T-021, T-032, T-061 |
| INV-8 | T-004, T-010, T-023, T-030, T-035, T-032, T-039, T-040, T-043, T-061 |