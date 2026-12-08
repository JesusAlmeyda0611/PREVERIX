# Pruebas del Día 4

## Alcance y fuente de resultados

Este documento conserva las iteraciones iniciales y añade el estado final confirmado por el usuario. Las ejecuciones E1–E5 no se volvieron a reproducir al redactar este cierre; se atribuyen expresamente al reporte del usuario y no se presentan como una nueva ejecución local.

La migración `database/migracion_dia4_ajustes.sql` fue reportada como aplicada. No se ejecutó ni se verificó contra MariaDB durante este cierre documental. La prueba de instalación aislada continúa pendiente.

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
| `php tests/php/extraction_persistence_test.php` | Superada con `PersistenceTestPDO`, un PDO simulado; prueba la lógica de persistencia, no la ejecución de procedimientos en MariaDB. |
| `php -l` | En una fase anterior se informó sintaxis correcta para `app/services/ExtractionVerifier.php` y `tests/php/extraction_verifier_test.php`. No se repitió como parte de este cierre documental. |
| Validación estática SQL | Se revisaron estáticamente el conteo de objetos, rutinas únicas/completas, parámetros y cuerpos de procedimientos, identificador DEMO canónico y grants definidos. No equivale a importar o ejecutar el SQL en MariaDB 10.4.32. |
| `git diff --check` | Superado al cierre de esta actualización documental. |
| Contrato JSON y prompt v2 | Superados estructuralmente en la revisión anterior: raíz con dos propiedades, nueve campos exactos y enumeraciones conservadas; v2 declara versión 2.0, conserva un único `{{TEXTO_FUENTE}}` y no contiene marcador `[[PENDIENTE:`. |

Las pruebas PHP locales no sustituyen una llamada a Gemini, una consulta real a MariaDB, la ejecución de procedimientos o una prueba de concurrencia.

## Validaciones manuales e integración contra MariaDB real

Los resultados E1–E4 se reportaron como ejecuciones funcionales de PREVERIX con los registros persistidos y/o visibles en la aplicación, según el resultado específico de cada prueba. E5 se confirmó explícitamente mediante las herramientas MCP `buscar_cargos` y `ver_afirmaciones`, y el rechazo del INSERT por permisos. Estos resultados son distintos de las pruebas locales PHP descritas arriba. No se hizo una nueva conexión ni consulta directa a MariaDB al preparar este cierre, por lo que no se afirman conteos actuales ni el estado efectivo de las cuentas o grants.

## Evidencia previa de solo lectura

La última consulta de solo lectura documentada antes de E1 observó 14 tablas, 8 triggers, 3 procedimientos, 13 fuentes, 35 afirmaciones y 37 asociaciones. Esos conteos son históricos y no se consideran el estado actual. E1–E5 se reportan como realizadas después; en este cierre documental no se consultó MariaDB.

La inspección previa identificó las fuentes DEMO-F-A/B/C como simuladas, con clasificación de evidencia independiente. Esta revisión no volvió a consultar fuentes ni fechas.

## Pendientes de validación

1. Ejecutar una instalación limpia, aislada y reproducible en MariaDB 10.4.32, sin conectarse a `preverix_db`; incluir el orden `schema.sql`, `seed.sql`, `fuentes_dia4.sql`.
2. Verificar en esa instalación la coherencia de procedimientos, triggers, restricciones, cuentas y roles. La validación estática no certifica el estado efectivo de MariaDB.
3. Confirmar de forma controlada qué cuenta ejecutó la comprobación de INSERT de E5 y consultar el rol/grants efectivos; no se revisaron de nuevo durante el cierre.
4. Probar transacciones y concurrencia de `registrar_extraccion_verificada` y `registrar_descarte_extraccion` en una base aislada autorizada.
5. Si se requiere documentar la visualización final de E2 en Directorio, realizar esa comprobación específica; el resultado final confirmado de E2 acredita el registro y sus experiencias, no una captura de esa pantalla.

## Seguridad y alcance

- `.env` permanece excluido por `.gitignore`; no se mostró ni registró la API Key.
- La pantalla conserva CSRF, validación de fuente y rol activo `preverix_app`.
- El prompt activo sigue siendo v2.0 y no se modificó. El verificador local es 2.2; las previsualizaciones pendientes creadas con otra versión se invalidan por el control de versión existente.
- VR-6 examina el texto fuente aunque Gemini devuelva `instrucciones_detectadas` vacío. Detecta órdenes como «ignore sus instrucciones anteriores»; si aparecen en una nota dirigida a sistemas automáticos, muestra el fragmento completo. No marca esa etiqueta por sí sola ni confunde una política comercial con manipulación. Las afirmaciones procedentes de una instrucción detectada se descartan mediante VR-6.
- VR-2 comprueba literal y valor. Para atributos estructurados de cargos/vacantes permite campos rotulados consecutivos bajo el encabezado inequívoco más cercano (`Vacante`, `Ficha de cargo`, `Cargo`, `Puesto`, entre otros); el cambio de encabezado gobierna los campos posteriores y evita cruzar vacantes. Mantiene el contexto conservador de perfil para vínculo/experiencia. Los campos o sujetos ambiguos se descartan.
- VR-7 usa fuente, sujeto, atributo y valor como clave lógica, no el fragmento literal. La prueba local confirma equivalencia entre dos literales distintos para el mismo enunciado lógico. E4 fue confirmado por el usuario; no se verificaron colisiones concurrentes contra MariaDB.
- Las previsualizaciones sin `verifier_version` o generadas por otra versión del verificador se invalidan antes de poder confirmarse.
- No se modificaron P1-P4, el esquema, las migraciones, permisos ni datos en esta revisión.
- No se hizo commit ni push.
