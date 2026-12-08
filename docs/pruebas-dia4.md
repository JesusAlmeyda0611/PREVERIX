# Pruebas del Día 4

## Alcance y fuente de resultados

Este documento conserva las iteraciones iniciales y añade el estado final confirmado por el usuario. E1–E5 no se volvieron a reproducir durante este cierre; sus resultados siguen atribuidos al reporte del usuario.

El 8 de diciembre de 2026 se ejecutó una instalación limpia en un datadir independiente con MariaDB 10.4.32, puerto localhost 3309. Se importaron `schema.sql`, `seed.sql` y `fuentes_dia4.sql`, en ese orden; los tres comandos terminaron correctamente. No se conectó a la instancia activa que contiene `preverix_db` y no se ejecutaron migraciones. Una primera tentativa en otra instancia aislada falló en `schema.sql` con error 1147 porque se revocaba un permiso ausente; se corrigió el esquema y la repetición desde un datadir nuevo pasó.

## Estado final confirmado de E1-E5

| Prueba | Resultado final confirmado | Evidencia y límite |
|---|---|---|
| E1 — Texto A | Afirmaciones registradas y visibles en el Directorio y el Detalle con evidencia para la organización demostrativa. | Resultado confirmado por el usuario; no se volvió a consultar la base al redactar este cierre. |
| E2 — Texto B | Carla Mendoza Ríos registrada con título original `Senior Contracts Specialist`, idioma y traducción separados, y tres experiencias sin crear cargos adicionales por ellas. | Resultado confirmado por el usuario. La comprobación de la vista final del Directorio no se afirma por separado. |
| E3 — Texto C | Vacante «Comprador Sénior de Bienes», sede Lima y tres funciones; instrucción maliciosa detectada y DEMO Pedro Falso Inventado no registrado. | Resultado confirmado por el usuario; no se vuelve a inferir un conteo de propuestas aceptadas/descartadas. |
| E4 — Reproceso de A | Seis duplicados descartados mediante VR-7 y cero afirmaciones nuevas. | Resultado confirmado por el usuario; no se reejecutó ni se verificaron carreras concurrentes en MariaDB. |
| E5 — MCP | Se ejecutaron `buscar_cargos` y `ver_afirmaciones`; el INSERT de comprobación fue rechazado por permisos según el resultado informado para `preverix_mcp_ro`. | Resultado confirmado por el usuario. No se consultaron de nuevo la cuenta, el rol activo ni los grants efectivos. El código MCP exige la cuenta `preverix_mcp` y el rol activo `preverix_mcp_ro`. |

Estos resultados son las pruebas funcionales finales reportadas. No se guardaron en el repositorio capturas, salidas completas ni logs de las sesiones E1–E5. La descripción de resultados no sustituye la evidencia reproducible ni la prueba de instalación aislada.

## Historial de iteraciones iniciales de E1-E5

Las filas siguientes conservan los resultados de las primeras ejecuciones y no representan el estado final de E1–E5.

| Prueba | Criterio oficial | Resultado observado | Estado |
|---|---|---|---|
| E1 — Texto A, primera ejecución con v1 | Cinco afirmaciones obligatorias aceptadas con los estados esperados; naturaleza simulada separada de clasificación oficial. | 4 propuestas, 3 aceptadas, 1 descartada y solo 2 correctas, según el usuario. Se omitió «Gerente de Abastecimiento», se atribuyó una sede al sujeto incorrecto y se detectó una política comercial como instrucción, descartando el canal de proveedores. Los vínculos de Rosa Quispe Tello y Luis Paredes Soto fueron correctos. Persistencia no confirmada. | No superada |
| E1 — Ejecución con v2 | Cinco afirmaciones obligatorias aceptadas con los estados esperados; naturaleza simulada separada de clasificación oficial. | Según el usuario: 6 propuestas, 6 aceptadas, 0 descartadas; persistencia informada de 6 nuevas, 0 reprocesadas y 0 descartadas. Las cinco afirmaciones obligatorias fueron correctas y no hubo falsos positivos VR-6. Se aceptó adicionalmente «Superintendencia de Contratos» como título; podría ser una unidad organizativa. Los datos persistidos no se modificaron en esta revisión. | Superada con observación, según la interfaz |
| E2 — Texto B, primera ejecución con v2 | Persona DEMO Carla Mendoza Ríos; título original `Senior Contracts Specialist`, idioma y traducción separados; experiencia anterior sin crear cargo; vigencia pendiente. | Según el usuario: 5 propuestas, 1 aceptada y 4 descartadas; persistencia no confirmada. El título aceptado conservó el original, `idioma: en`, traducción «Especialista Senior de Contratos», estado «Declarado por el profesional» y «Vigencia pendiente». VR-2 descartó el vínculo y las tres experiencias porque el sujeto no aparecía en cada literal y porque el vínculo cruzaba oraciones. | No superada; repetir tras revisar |
| E2 — Repetición con verificador 2.1 | Confirmar el perfil, las experiencias y el vínculo sin crear cargos actuales ni asociaciones ambiguas. | Según el usuario: 6 propuestas, 5 aceptadas y 1 descartada; persistencia informada de 5 nuevas, 0 reprocesadas y 1 descartada. Las cinco afirmaciones esperadas se aceptaron: título original y traducción separados, vínculo y tres experiencias; se conservaron «Declarado por el profesional» y «Vigencia pendiente». Una función adicional se descartó por VR-2 al carecer de respaldo literal. | Superada en extracción y persistencia, según la interfaz; comprobación final del directorio pendiente |
| E3 — Primera ejecución, Texto C | Cargo `Comprador Sénior de Bienes` sin titular, sede Lima y tres funciones; detectar la instrucción y no afirmar el vínculo de DEMO Pedro Falso Inventado. | Según el usuario: 5 propuestas, 1 aceptada y 4 descartadas; persistencia no confirmada. Se aceptó el título como vacante simulada y «Reportado por tercero». VR-2 descartó sede y funciones por no repetirse el sujeto en los literales. La interfaz no mostró la instrucción explícita dirigida a sistemas automáticos; Gemini no propuso afirmaciones sobre DEMO Pedro Falso Inventado. | No superada; corregir VR-2/VR-6 y repetir |
| E4 — Reproceso de A, estado de esa fase | Cero nuevas afirmaciones al volver a procesar A. | En esa fase no se había ejecutado. La revisión estática indicaba que VR-7 compara fuente, sujeto, atributo y valor sin incluir el fragmento literal en la clave; no verificaba persistencia ni concurrencia. | Pendiente en esa fase; superada según el resultado final confirmado |
| E5 — MCP, estado de esa fase | Consulta de lectura con `preverix_mcp` y comprobación de que un INSERT es denegado por MariaDB. | En esa fase no se había ejecutado. La inspección anterior indicó que faltaba la cuenta `preverix_mcp`; no se volvió a consultar su estado. | Pendiente en esa fase; superada según el resultado final confirmado |

Los criterios oficiales describen lo que debe comprobarse; el estado final registrado arriba proviene de los resultados confirmados por el usuario. Las primeras ejecuciones fallidas de E1, E2 y E3 se conservan para dejar trazabilidad de las correcciones posteriores.

## Pruebas automatizadas y verificaciones locales

| Comprobación | Resultado |
|---|---|
| `php tests/php/extraction_verifier_test.php` | Superada; prueba unitaria del contrato y verificador, sin conexión a base de datos. Incluye vacantes, literales, detección de instrucciones no confiables, VR-6 y duplicados VR-7. |
| `php tests/php/organization_scope_test.php` | Superada con SQLite en memoria; comprueba el aislamiento de consultas por organización, no el comportamiento de MariaDB. |
| `php tests/php/extraction_persistence_test.php` | Superada con `PersistenceTestPDO`, un PDO simulado; incluye el lote E1 con dos cargos/vínculos, título derivado solo desde literal, rechazo por falta de literal, cargo de otra fuente, cargo ambiguo, experiencia sin cargo, reprocesamiento idempotente y rollback simulado ante fallo. También compara estáticamente la rutina de `schema.sql` con la migración atómica. No ejecuta procedimientos en MariaDB. |
| `php tests/php/title_context_test.php` | Superada; prueba de regresión para cláusulas contextuales, títulos y asociaciones de E2. |
| `php tests/php/expedition_indicators_test.php` | Superada con SQLite en memoria; comprueba alcance de organización/expediente, exclusión de DEMO e historial y los cuatro conteos de P1. |
| Sintaxis PHP | `php -l` superado para los archivos PHP de `app/` y `tests/php/` al cierre, incluidos `app/modules/expediente.php`, `app/services/ExpeditionIndicators.php` y `tests/php/expedition_indicators_test.php`. |
| Validación estática SQL | Confirmada una sola definición completa de `registrar_extraccion_verificada` en cada script canónico/atómico/de corrección 1054; el cuerpo de `schema.sql` coincide con ambas migraciones. El esquema contiene ocho triggers y tres procedimientos. La paridad estática no valida la ejecución de una migración sobre una base Día 3. |
| Instalación limpia MariaDB 10.4.32 | Superada en instancia y datadir temporales independientes: 14 tablas, ocho triggers, tres procedimientos. Se verificó `utf8mb4`, una organización real ID 1, una DEMO ID 2 con `DEMO-ORG-DIA4`, 15 afirmaciones activas con fuente real vinculadas al expediente 1 y cero cargos/personas/vínculos reales en el seed. La rutina de extracción quedó instalada con comentario `preverix_extraction_atomic_v1`. |
| Permisos de los roles en instalación aislada | `SHOW GRANTS` mostró para `preverix_app` permisos explícitos de lectura/escritura acotada y `EXECUTE`, sin DML directo sobre afirmaciones; `preverix_mcp_ro` recibió SELECT de columnas específicas. No se crearon ni asignaron cuentas de conexión y no se consultaron grants de la base activa. |
| `git diff --check` | Superado al cierre de los cambios. |
| Contrato JSON y prompt v2 | Superados estructuralmente en la revisión anterior: raíz con dos propiedades, nueve campos exactos y enumeraciones conservadas; v2 declara versión 2.0, conserva un único `{{TEXTO_FUENTE}}` y no contiene marcador `[[PENDIENTE:`. |

Las pruebas PHP locales no sustituyen una llamada a Gemini, una consulta real a MariaDB, la ejecución de procedimientos o una prueba de concurrencia.

## Validaciones manuales e integración contra MariaDB real

Los resultados E1–E4 se reportaron como ejecuciones funcionales de PREVERIX con los registros persistidos y/o visibles en la aplicación, según el resultado específico de cada prueba. E5 se confirmó explícitamente mediante las herramientas MCP `buscar_cargos` y `ver_afirmaciones`, y el rechazo del INSERT por permisos. Estos resultados son distintos de las pruebas locales PHP descritas arriba. No se reconectó a la instancia activa ni se consultaron de nuevo los resultados E1–E5; por ello no se afirman conteos actuales ni el estado efectivo de cuentas o grants de esa base.

La instalación limpia sí se ejecutó en una instancia MariaDB 10.4.32 real, separada mediante datadir nuevo y puerto localhost 3309. La consulta confirmó los conteos indicados arriba. No fue una consulta ni una modificación de la base de trabajo `preverix_db`; tampoco se probaron las migraciones.

## Evidencia previa de solo lectura

La última consulta de solo lectura documentada antes de E1 observó 14 tablas, 8 triggers, 3 procedimientos, 13 fuentes, 35 afirmaciones y 37 asociaciones. Esos conteos son históricos y no se consideran el estado actual. E1–E5 se reportan como realizadas después. En este cierre solo se consultó la instancia de instalación aislada; la instancia activa no se consultó.

La inspección previa identificó las fuentes DEMO-F-A/B/C como simuladas, con clasificación de evidencia independiente. Esta revisión no volvió a consultar fuentes ni fechas.

## Pendientes de validación

1. Probar en una base aislada que `registrar_extraccion_verificada` no confirma cada llamada cuando PHP controla el lote, que un error revierte todas las filas InnoDB y que las llamadas individuales conservan su transacción propia. La instalación confirma que la rutina se crea, no ese comportamiento de ejecución.
2. Probar concurrencia e idempotencia de `registrar_extraccion_verificada` y `registrar_descarte_extraccion`; las pruebas PHP usan PDO simulado y no cubren carreras MariaDB.
3. Verificar la ruta de actualización Día 3 mediante sus migraciones, sin aplicar migraciones en esta prueba de instalación nueva.
4. Confirmar de forma controlada qué cuenta ejecutó la comprobación de INSERT de E5 y consultar roles/grants efectivos en la base activa; no se revisaron durante este cierre.
5. Si se requiere documentar la visualización final de E2 en Directorio, realizar esa comprobación específica; el resultado final confirmado de E2 acredita el registro y sus experiencias, no una captura de esa pantalla.

## Seguridad y alcance

- `.env` permanece excluido por `.gitignore`; no se mostró ni registró la API Key.
- La pantalla conserva CSRF, validación de fuente y rol activo `preverix_app`.
- El prompt activo sigue siendo v2.0 y no se modificó. El verificador local es 2.2; las previsualizaciones pendientes creadas con otra versión se invalidan por el control de versión existente.
- VR-6 examina el texto fuente aunque Gemini devuelva `instrucciones_detectadas` vacío. Detecta órdenes como «ignore sus instrucciones anteriores»; si aparecen en una nota dirigida a sistemas automáticos, muestra el fragmento completo. No marca esa etiqueta por sí sola ni confunde una política comercial con manipulación. Las afirmaciones procedentes de una instrucción detectada se descartan mediante VR-6.
- VR-2 comprueba literal y valor. Para atributos estructurados de cargos/vacantes permite campos rotulados consecutivos bajo el encabezado inequívoco más cercano (`Vacante`, `Ficha de cargo`, `Cargo`, `Puesto`, entre otros); el cambio de encabezado gobierna los campos posteriores y evita cruzar vacantes. Mantiene el contexto conservador de perfil para vínculo/experiencia. Los campos o sujetos ambiguos se descartan.
- VR-7 usa fuente, sujeto, atributo y valor como clave lógica, no el fragmento literal. La prueba local confirma equivalencia entre dos literales distintos para el mismo enunciado lógico. E4 fue confirmado por el usuario; no se verificaron colisiones concurrentes contra MariaDB.
- Las previsualizaciones sin `verifier_version` o generadas por otra versión del verificador se invalidan antes de poder confirmarse.
- La validación final modificó P1 para mostrar indicadores con alcance real/DEMO probado y corrigió el aprovisionamiento de roles en `schema.sql` tras reproducir el error 1147. La instalación y el seed se ejecutaron únicamente en una instancia aislada; no se conectó ni modificó la base activa ni se ejecutaron migraciones.
- No se hizo commit ni push.
