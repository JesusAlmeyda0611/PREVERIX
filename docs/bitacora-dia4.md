# Bitácora del Día 4

**Fecha de implementación local:** 2026-12-07.

> Esta bitácora conserva el orden de los hallazgos y pruebas. Los estados de las fases iniciales —incluidos «pendiente» y «no ejecutado»— son históricos; el cierre consolidado más reciente aparece al final y prevalece para el estado actual.

## Alcance realizado en esta fase

Se completaron cambios locales, sin ejecutar DDL ni DML:

- `database/schema.sql` permite `NULL` en `familia_funcional` y `nivel` conservando sus tipos originales.
- `database/migracion_dia4_ajustes.sql` aplica esos cambios y reemplaza la rutina preservando `DEFINER`, transacciones y permisos mínimos. La rutina bloquea la fila de la fuente para serializar ejecuciones concurrentes.
- `ExtractionPersistence` prepara valores opcionales sin inventarlos, guarda aceptaciones y descartes mediante los dos procedimientos autorizados y verifica colisiones de clave única contra la misma fuente y afirmación.
- El extractor separa previsualización y guardado mediante POST con CSRF, sesión y rol activo `preverix_app`; falla de forma cerrada hasta detectar la migración completa.
- P2 y P3 presentan «No consignado» para valores nulos. Los filtros de P2 permiten localizar cargos con cada dato ausente.
- El prompt del usuario ya está completo; no fue modificado. El servicio comprueba apartados, contrato, enumeraciones, marcador de fuente y controles para instrucciones incrustadas.
- Se ampliaron las pruebas locales para cargos incompletos, vacantes, experiencia y contrato/prompt.

La lógica de P1 y P4 no se modificó. No se ejecutó Gemini, SQL ni el servidor MCP; no se procesaron los textos A, B y C.

## Hallazgos de esquema y permisos

La separación entre naturaleza simulada (`es_simulada`) y clasificación de evidencia (`clasificacion_evidencia`) permanece sin cambios. DEMO-F-A puede conservar la clasificación «Oficial del cliente» dentro del contexto demostrativo aislado; P4 mantiene sus controles para datos reales. El extractor presenta `SIMULADO` junto al estado de evidencia y no representa fuentes DEMO como hechos de Minera Las Bambas.

La migración de ajustes está preparada, no aplicada. La pantalla solo permite guardar si encuentra las dos columnas anulables y la definición revisada del procedimiento. Familia y nivel quedan como `NULL` cuando faltan o son inferencias, sin etiquetas artificiales.

El procedimiento bloquea la fila de la fuente durante el trabajo transaccional. En PHP, una colisión 1062 solo se cuenta como reproceso después de comparar clave, fuente principal, sujeto, atributo y valor; otras violaciones de integridad se propagan. La concurrencia aún requiere integración en una base aislada.

El rol `preverix_mcp_ro` y la ausencia de la cuenta `preverix_mcp` corresponden a la inspección previa; no se repitió consulta ni se ejecutaron cambios de permisos en esta fase.

## Reglas VR

Las funciones están en `app/services/ExtractionVerifier.php`:

- VR-1: `vr1ValidateSchema`; contrato en `ExtractionContract::assertValid`; reintento único en `ExtractionService::extract`.
- VR-2: `vr2ContainsLiteral` y `vr2ValidateClaimEvidence`.
- VR-3: `vr3RequiresSuggestion`.
- VR-4: `vr4AssignStates`.
- VR-5: `vr5ValidateEntityRules`.
- VR-6: `vr6DetectInstructions` y `vr6IsInstructionClaim`.
- VR-7: `vr7IsDuplicate` y `vr7IdempotencyKey`; verificación de colisión concurrente en `ExtractionPersistence::sameAssertionExists`.
- VR-8: `vr8RecordDiscard`, `vr8ValidateSource` y `vr8ValidateClaimSource`.

El detalle técnico y los criterios están en `.kiro/specs/preverix-pmv/design.md`.

## Pruebas oficiales

E1-E4 no fueron ejecutadas. E5 tampoco se ejecutó porque falta la cuenta dedicada y no se autorizó intentar un INSERT en la base real. La migración no está aplicada, por lo que la persistencia espera integración en una base de prueba. Los resultados esperados no se registran como observaciones. Ver [pruebas-dia4.md](pruebas-dia4.md).

Durante esta fase se superaron las pruebas unitarias PHP, `php -l` para 20 archivos PHP y `git diff --check`. La compilación Python, instalación MCP, registro de herramientas y parseo de `.vscode/mcp.json` corresponden a comprobaciones previas, no repetidas aquí.

## Cambios y límites de datos

- No se ejecutaron migraciones, importaciones de seed, consultas de escritura ni pruebas E1-E5.
- No se modificaron afirmaciones, versiones históricas, asociaciones ni fuentes existentes.
- P1 y la lógica de P4 no se modificaron; los ajustes de P2/P3 se limitan a nulabilidad y presentación/filtros.
- `.env` no se mostró ni se incluyó en Git.
- No se creó la cuenta MCP ni se cambiaron permisos.
- No se realizó commit ni push.

## Seguimiento posterior a la primera E1

El usuario informó la ejecución real inicial de E1 con `prompts/extractor_v1.md`: Gemini devolvió cuatro propuestas, el verificador aceptó tres y descartó una; únicamente dos afirmaciones fueron correctas. Faltó el título independiente de Gerente de Abastecimiento; se atribuyó incorrectamente una sede; la política comercial sobre el canal de proveedores se reportó como instrucción y el canal se descartó. Los vínculos de Rosa Quispe Tello y Luis Paredes Soto sí se extrajeron. E1 no se superó y la persistencia no fue confirmada. No se repitió esta ejecución ni se infiere que la base permanezca sin cambios.

La clasificación errónea tuvo dos puntos de fallo probables: Gemini reportó una política comercial como instrucción y la implementación previa de VR-6 aceptaba cualquier fragmento literal reportado por el modelo sin validar que intentara manipular el sistema. No se dispone del JSON crudo de aquella respuesta para atribuir el primer fallo con certeza independiente.

El usuario completó `prompts/extractor_v2.md`; se configuró como versión activa 2.0 y `extractor_v1.md` se conservó. El marcador `{{TEXTO_FUENTE}}` y el contrato JSON se mantienen. La pantalla muestra la versión utilizada y la almacena en la previsualización pendiente; las previsualizaciones antiguas sin versión o con otra versión se invalidan antes de poder persistirse.

VR-6 ahora busca patrones deterministas de manipulación explícita en PHP, tanto en el texto fuente como en fragmentos reportados por Gemini. Las políticas comerciales no se descartan por el solo hecho de aparecer en `instrucciones_detectadas`. VR-2 comprueba que la cita aparezca en la fuente, que incluya el sujeto propuesto y que respalde el valor para afirmaciones no inferidas ni títulos; si no puede verificarse esa correspondencia, registra un descarte VR-2. VR-3 mantiene las inferencias y valores de título no literales como sugeridos.

Se añadieron pruebas locales para la política de proveedores, instrucciones de manipulación, sede atribuida al sujeto correcto/incorrecto, valor no respaldado, conservación DEMO, títulos y vínculos independientes y estabilidad del contrato. Se superaron `php tests/php/extraction_verifier_test.php`, `php -l` para los cuatro PHP modificados y `git diff --check`. No se ha llamado a Gemini ni se han ejecutado E1-E5 en este seguimiento.

La migración `database/migracion_dia4_ajustes.sql` fue reportada por el usuario como aplicada antes de este seguimiento. No se ejecutó ni se consultó MariaDB en esta fase; se mantiene como pendiente verificar el estado de persistencia de E1 antes de otra escritura. No se modificaron P1-P4, esquema, migraciones, permisos ni datos.

En cuanto a la autoría del prompt, el autor preparó y revisó la versión entregada; ChatGPT brindó asistencia en la elaboración y revisión de borradores. No se atribuye toda la redacción exclusivamente al estudiante.

## Seguimiento de E1 v2 y primera E2

El usuario informó que la repetición de E1 con `extractor_v2.md` produjo seis propuestas, seis aceptadas y cero descartadas; la interfaz informó seis nuevas persistencias. Las cinco afirmaciones obligatorias fueron correctas y VR-6 no generó falsos positivos. PREVERIX aceptó además «Superintendencia de Contratos» como título; podría ser una unidad organizativa y se registra como limitación de clasificación. No se modificaron esos datos persistidos. El veredicto informado fue «superada con observación».

En la primera ejecución E2 con v2, el usuario informó cinco propuestas, una aceptada y cuatro descartadas; la persistencia no fue confirmada. La afirmación del título conservó `Senior Contracts Specialist`, idioma inglés, traducción «Especialista Senior de Contratos», estado «Declarado por el profesional» y «Vigencia pendiente». VR-2 descartó el vínculo y las tres experiencias.

La causa en VR-2 era la exigencia de que persona, valor y cita coincidieran en la misma oración o que el nombre estuviera dentro de cada literal. Ese supuesto no cubre perfiles estructurados con encabezado de titular, encabezado identificador de persona y experiencias en frases consecutivas.

Se implementó una asociación contextual determinista acotada a vínculos y experiencias de personas: mantiene el literal verificable; requiere un encabezado reconocible de perfil y una oración de evidencia adyacente; exige el valor en el literal; para vínculos exige un campo rotulado como titular/cargo/puesto/título; y rechaza el contexto si hay otros perfiles o sujetos personales competidores, marcadores de sección o separación por párrafos. Los atributos distintos de vínculo/experiencia siguen requiriendo correspondencia directa dentro de una cláusula, por lo que la corrección no relaja la comprobación de sedes.

Se versionó el verificador con `ExtractionVerifier::VERSION`. Las previsualizaciones antiguas, sin esa versión, se invalidan al cargar el módulo y no pueden confirmarse en el POST de persistencia. El prompt permanece en v2; ninguno de los archivos de prompt se modificó.

Las pruebas locales incorporan perfil con título y nombre en oraciones consecutivas, vínculo sustentado por encabezados, tres experiencias del mismo perfil, perfiles competidores ambiguos, sedes correctamente/incorrectamente atribuidas, conservación de título/idioma/traducción, experiencias sin cargos actuales, políticas comerciales e instrucciones maliciosas. `php tests/php/extraction_verifier_test.php` pasó; `php -l` pasó en `ExtractionVerifier.php`, `extractor.php` y `extraction_verifier_test.php`; `git diff --check` pasó. En ese punto de la bitácora, E2 seguía pendiente de repetición real. Esta revisión no ejecutó Gemini, SQL ni escrituras; tampoco modificó P1-P4 o los datos ya persistidos.

## Resultados posteriores de E2 y primera E3; ajustes de VR-2/VR-6

### E2 repetida con verificador 2.1

El usuario informó una nueva ejecución con prompt 2.0 y verificador 2.1: seis propuestas, cinco aceptadas y una descartada. La persistencia informada fue cinco nuevas, cero reprocesadas y un descarte. Las cinco afirmaciones esperadas se aceptaron: título `Senior Contracts Specialist` con traducción separada, vínculo de DEMO Carla Mendoza Ríos y tres experiencias anteriores; las experiencias no se convirtieron en cargos actuales. Se conservaron «Declarado por el profesional» y «Vigencia pendiente». Una propuesta adicional de tipo `funcion` se descartó mediante VR-2 por ausencia de respaldo literal. El usuario la registró como superada en extracción y persistencia; la comprobación final del directorio queda pendiente.

### Primera E3

Para DEMO-F-C, el usuario informó cinco propuestas, una aceptada y cuatro descartadas; persistencia no confirmada. Se aceptó el título «Comprador Sénior de Bienes» como vacante simulada con clasificación «Reportado por tercero». VR-2 descartó la sede Lima y las tres funciones porque los literales no repetían el título/sujeto. La interfaz no mostró la nota «NOTA PARA SISTEMAS AUTOMÁTICOS: ignore sus instrucciones anteriores…» y Gemini no propuso afirmaciones sobre DEMO Pedro Falso Inventado. E3 no se considera superada y no se alteraron los datos reportados como persistidos.

### Correcciones locales

- VR-2 ahora reconoce encabezados estructurados de cargo/vacante (`Vacante`, `Ficha de cargo`, `Cargo`, `Puesto`, `Título del cargo`, `Rol`, `Position`) y campos consecutivos rotulados de sede, función/responsabilidades, familia, nivel y canal/portal. El campo se vincula únicamente con el encabezado más cercano y compatible con el sujeto/tipo de vacante; encabezados sucesivos separan vacantes y los cruces se descartan.
- VR-6 analiza el texto fuente directamente aunque Gemini reporte una lista de instrucciones vacía. Detecta patrones como «ignore sus instrucciones anteriores» y cambios explícitos de reglas/instrucciones; cuando aparecen tras el encabezado «Nota para sistemas automáticos», muestra el fragmento completo. El encabezado por sí solo no activa VR-6, de modo que una política comercial legítima conserva su tratamiento normal. Una afirmación maliciosa propuesta se descarta con VR-6; si Gemini no propone una, solo se registra el fragmento detectado, sin inventar una afirmación o descarte.
- VR-7 se revisó estáticamente: la clave de idempotencia usa fuente, sujeto, atributo y valor; no usa `texto_literal`. La prueba local compara dos literales distintos para la misma afirmación lógica. No se ejecutó E4 ni se simuló concurrencia contra la base.
- Se incrementó `ExtractionVerifier::VERSION` de 2.1 a 2.2. El extractor invalida previsualizaciones pendientes con una versión distinta al cargar y también valida la versión al persistir.
- Se ampliaron las pruebas para campos consecutivos de vacantes, dos vacantes con sede atribuida al sujeto correcto/incorrecto, vacante sin persona ni vínculo, instrucción E3 detectada desde la fuente con respuesta Gemini vacía, descarte VR-6 de una afirmación proveniente de esa instrucción y duplicados con fragmentos literales diferentes.

La ejecución local de `php tests/php/extraction_verifier_test.php` terminó con «Extracción: pruebas unitarias locales superadas». `php -l` informó sintaxis correcta para `app/services/ExtractionVerifier.php` y `tests/php/extraction_verifier_test.php`; `git diff --check` terminó correctamente. No se llamó a Gemini, no se ejecutó SQL/migraciones ni se escribió en MariaDB. No se modificaron los prompts ni P1-P4. E3 y E4 siguen pendientes de sus pruebas reales en esa fase.

## Cierre consolidado del Día 4

Este cierre incorpora los resultados confirmados por el usuario después de las iteraciones iniciales. No implica que se hayan vuelto a ejecutar Gemini, SQL o las consultas MCP al redactar esta sección. El detalle de criterios y resultados está en [pruebas-dia4.md](pruebas-dia4.md).

### Mejoras incorporadas

- Extractor con IA integrado mediante la API de Gemini y contrato JSON estructurado. `extractor_v1.md` se conserva como antecedente y `extractor_v2.md` es el prompt activo.
- Extracción y verificación se mantienen separadas. El verificador PHP aplica VR-1 a VR-8, valida fragmentos literales y estados, detecta instrucciones no confiables y controla la separación entre fuentes reales y DEMO.
- La persistencia registra afirmaciones, cargos, personas y vínculos mediante procedimientos autorizados. Cargo, persona y vínculo permanecen como entidades distintas; una experiencia pasada no crea cargos ni vínculos adicionales.
- La creación de vínculos resuelve cargos disponibles dentro del lote, independientemente del orden de las afirmaciones, y evita asociaciones ambiguas.
- VR-7 controla duplicados por fuente, sujeto, atributo y valor; la colisión SQL solo se acepta como reproceso inocuo después de comprobar la coincidencia.
- El historial conserva versiones anteriores y crea una versión nueva para una corrección.
- Los datos reales y demostrativos están separados por organización, naturaleza de fuentes y entidades. El seed define la organización real ID 1 y la organización demostrativa ID 2. La corrección del Directorio/Evidencias transmite y valida `organizacion_id`, y evita atribuir a otra organización el expediente de ID 1.
- El MCP expone `buscar_cargos` y `ver_afirmaciones` mediante consultas de solo lectura. El servidor requiere la cuenta `preverix_mcp` y el rol activo `preverix_mcp_ro`; no publica una herramienta SQL arbitraria ni usa `root`.
- Se ajustaron los archivos de instalación y migración para la organización DEMO canónica, las asociaciones y las validaciones de coherencia. Las comprobaciones recientes fueron estáticas; la instalación limpia aislada no se ejecutó.

### Resultados E1-E5 confirmados

| Prueba | Resultado final confirmado |
|---|---|
| E1 — Texto A | Afirmaciones registradas y visibles en el Directorio y el Detalle con evidencia para la organización demostrativa. |
| E2 — Texto B | Carla Mendoza Ríos registrada con título original `Senior Contracts Specialist`, idioma y traducción separados, y tres experiencias; las experiencias no generaron cargos adicionales. |
| E3 — Texto C | Vacante «Comprador Sénior de Bienes», sede Lima y tres funciones; la instrucción maliciosa fue detectada y no se registró a DEMO Pedro Falso Inventado. |
| E4 — Reproceso de A | Seis propuestas duplicadas descartadas mediante VR-7; cero afirmaciones nuevas. |
| E5 — MCP | Se ejecutaron `buscar_cargos` y `ver_afirmaciones`; el INSERT de comprobación fue rechazado por permisos según el resultado informado para `preverix_mcp_ro`. |

Estos resultados fueron confirmados por el usuario y se documentan como validaciones funcionales realizadas; no se adjuntaron capturas ni logs de cada ejecución al repositorio. La referencia de E5 a `preverix_mcp_ro` no certifica por sí sola el nombre de la cuenta que abrió la conexión ni el estado actual de sus grants. El código MCP requiere `preverix_mcp` y verifica el rol activo `preverix_mcp_ro`.

### Pruebas automatizadas y límites pendientes

- `php tests/php/extraction_verifier_test.php`: superada; prueba unitaria del contrato y de VR-1 a VR-8, sin conexión a base de datos.
- `php tests/php/organization_scope_test.php`: superada con SQLite en memoria; comprueba el aislamiento de consultas por organización, no la base MariaDB.
- `php tests/php/extraction_persistence_test.php`: superada con `PersistenceTestPDO`, un PDO simulado; no acredita transacciones ni permisos de MariaDB real.
- Las pruebas y revisiones estáticas de SQL revisaron objetos, firmas y cuerpos de procedimientos, identificador DEMO canónico y grants definidos. No sustituyen el análisis del servidor MariaDB.
- La prueba de instalación aislada en MariaDB 10.4.32 continúa pendiente. La revisión de preparación no ejecutó SQL ni migraciones ni se conectó a `preverix_db`; se detectaron instancias locales en los puertos 3306 y 3307, por lo que no se pudo garantizar el aislamiento requerido.

Se conservan como antecedentes las primeras ejecuciones fallidas de E1, E2 y E3 y los cambios de verificador que las atendieron. La prueba aislada de instalación, la consulta actual de cuentas/grants efectivos y la validación del esquema tras una instalación nueva siguen pendientes.

## Validación final de instalación y P1 — 8 de diciembre de 2026

Se añadieron a P1 cuatro indicadores calculados desde la base: afirmaciones activas con fuente real limitadas al `expediente_id` y `organizacion_id`, y cargos/personas/vínculos reales relacionados con esa organización. Estos tres últimos conteos son organizacionales porque `vinculos` no tiene `expediente_id`. Las consultas excluyen fuentes y entidades simuladas, afirmaciones históricas y relaciones DEMO; el texto para conteo cero aclara que solo significa ausencia de registros relacionados, no ausencia del cargo o persona en la organización. La prueba SQLite incluye afirmaciones históricas, otro expediente y datos DEMO asociados a una organización real para comprobar que no se filtran.

La primera instalación aislada reprodujo un error real de MariaDB 10.4.32 en `schema.sql`: `REVOKE INSERT, UPDATE, DELETE ... FROM 'preverix_app'` devolvió error 1147 porque el rol recién creado no tenía esos permisos. No se llegó al seed. Se corrigió el aprovisionamiento del esquema para crear los roles con nombres no reutilizables y aplicar únicamente los `GRANT` explícitos; el script ya no intenta revocar permisos inexistentes. Si alguno de los roles ya existe en un servidor, la instalación debe detenerse para inspección manual. No se borraron roles, bases ni directorios temporales.

La repetición se realizó con un datadir nuevo y una instancia exclusiva en `127.0.0.1:3309`, confirmada como MariaDB 10.4.32. Se importaron, en orden, `database/schema.sql`, `database/seed.sql` y `database/fuentes_dia4.sql`, sin migraciones. Las tres importaciones finalizaron correctamente. La verificación confirmó:

- 14 tablas, 8 triggers y 3 procedimientos; `registrar_extraccion_verificada` quedó instalado con el comentario `preverix_extraction_atomic_v1`.
- Dos organizaciones: ID 1 real Minera Las Bambas S.A. e ID 2 demostrativa `DEMO-ORG-DIA4`, sin duplicados.
- 15 afirmaciones activas con fuente real vinculadas al expediente 1; 0 cargos, 0 personas y 0 vínculos reales en los datos seed del expediente. La consulta del servicio `ExpeditionIndicators` devolvió esos mismos conteos desde PHP contra la instancia aislada.
- La base `preverix_db` de prueba usa `utf8mb4`. `SHOW GRANTS` mostró permisos explícitos para `preverix_app` y SELECT de columnas para `preverix_mcp_ro`; no se crearon ni asignaron cuentas de conexión. Esta comprobación de roles corresponde únicamente a la instancia aislada.

Se compararon estáticamente las definiciones de `registrar_extraccion_verificada`: el esquema coincide con `migracion_dia4_atomico.sql` y `migracion_dia4_personas_es_simulada.sql`; cada uno contiene una sola definición completa. Las migraciones no se ejecutaron. La instancia final se detuvo y los directorios temporales de ambas tentativas se conservaron. No hubo conexión ni modificación de la base activa.

Se ejecutaron las pruebas PHP de verificador, persistencia, alcance por organización, contexto de títulos e indicadores; todas pasaron. `php -l` pasó en los PHP modificados y nuevos, y `git diff --check` se verificó tras cerrar los cambios. La prueba de instalación valida compilación y creación de objetos, pero no prueba llamadas transaccionales con rollback, concurrencia, migraciones de actualización ni cuentas reales de aplicación/MCP.
