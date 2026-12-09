# Bitácora del Día 5 — Auditor, A2 y estratega R01

**Autor:** Almeyda Chico Jesús Jean Piere

**Modalidad:** Individual

**Referencia principal:** RETO PREVERIX — Documento 5, Día 5: Agentes y orquestación

**Ruta del estratega:** Ruta B, agente en Copilot/VS Code con herramientas MCP de solo lectura y aceptación en PREVERIX.

## Alcance

Se conserva el auditor determinista y el mapa familia × nivel del expediente real. Para A2 se agregó un expediente DEMO independiente con su matriz de nueve celdas, además de dos demostraciones separadas: una transición persistida con fuente y cargo simulados a través de P4, y una vista sintética en memoria para ilustrar la cobertura completa.

En el cierre del bloque 1 se implementó el auditor determinista y la demostración A2. El bloque 2 añadió las herramientas MCP de lectura `ver_vacios` y `ver_expediente`. El bloque 3 implementa el agente estratega y la aceptación del plan R01 por Ruta B. n8n permanece fuera del alcance y no se alteraron las validaciones de persistencia de afirmaciones.

## Expediente DEMO independiente

`database/seed_dia5_demo.sql` crea o completa idempotentemente el expediente `PREVERIX - DEMO A2` bajo la organización simulada `DEMO-ORG-DIA4`. Toma las combinaciones familia × nivel y prioridades de la matriz de referencia existente y crea únicamente el expediente y sus celdas. No crea ni duplica cargos, personas, vínculos o afirmaciones; tampoco modifica el expediente real de Minera Las Bambas.

Los cargos canónicos DEMO ya existentes cubren las nueve combinaciones familia × nivel. P4 permite asociar uno de esos cargos y una fuente DEMO a una nueva afirmación vinculada al expediente y a una celda de la matriz. La persistencia sigue delegada en `registrar_version_afirmacion`.

## Adaptación de A2 y justificación

El flujo de producción no permite guardar `Confirmado por el cliente` con una fuente simulada: P4 y `registrar_version_afirmacion` exigen una fuente oficial no simulada. Esta condición protege la distinción entre fuentes reales y registros DEMO. Por ello, no se debilitó la regla ni se presentó información simulada como confirmación de Minera Las Bambas.

La transición demostrable desde la aplicación usa P4 con organización, expediente, fuente y cargo DEMO; registra un texto que identifica expresamente su carácter sintético, con estado `Declarado por el profesional` y vigencia `Vigencia pendiente`. El auditor debe mostrar `Evidencia parcial` en esa celda, no `Con evidencia del cliente`. Las demás celdas permanecen sin evidencia hasta que se registren datos separados por el flujo válido.

La transición sintética a `Con evidencia del cliente` y el escenario de nueve celdas cubiertas se validan por separado en `tests/php/a2_simulation_test.php` y se presentan en `page=simulacion-a2`. La fixture se procesa en memoria, no se persiste en la base principal y la pantalla advierte expresamente que no es evidencia real ni un resultado de auditoría de fuentes registradas. En ese escenario se presenta la frase obligatoria:

> Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos

La frase en la vista sintética describe exclusivamente el escenario hipotético de la fixture; no constituye una conclusión sobre el cliente.

## Demostración desde el navegador

1. Importar `database/seed_dia5_demo.sql` en `preverix_db`. El script es reejecutable y no inserta afirmaciones.
2. Abrir `index.php?page=auditoria` y seleccionar el expediente marcado como DEMO `PREVERIX - DEMO A2`; inicialmente se espera ver nueve celdas sin evidencia.
3. En `index.php?page=afirmaciones`, seleccionar la organización `DEMO-ORG-DIA4`, el expediente A2, una celda vacía, un cargo DEMO cuya familia y nivel coincidan y la fuente simulada `DEMO-F001`.
4. Registrar una afirmación descriptiva, sin datos personales ni hechos atribuidos a Las Bambas. Usar `Declarado por el profesional`, `Vigencia pendiente`, independencia `No determinada` y un motivo que indique que se trata de un registro sintético de demostración.
5. Volver al auditor del mismo expediente y comprobar que la celda aparece como `Evidencia parcial`, con etiquetas DEMO y sin afectar la matriz real.
6. Abrir `index.php?page=simulacion-a2` para presentar el escenario sintético de nueve celdas, la clasificación `Con evidencia del cliente` y la frase obligatoria. Esta vista no escribe ni lee afirmaciones para fabricar cobertura.

Para repetir la transición persistida sin borrar historial ni duplicar afirmaciones, elegir otra celda aún vacía y un cargo DEMO compatible. Las afirmaciones creadas son versionadas y no deben eliminarse para reiniciar una demostración.

## Resultado comprobado

- Se importó dos veces el seed A2. Se mantuvo un único expediente DEMO con nueve combinaciones únicas; no se precargaron afirmaciones.
- P4 guardó una afirmación DEMO mediante `registrar_version_afirmacion` para `Cadena de suministro × Gerencia`, asociada al cargo DEMO `DEMO-C001`, la celda del expediente A2 y la fuente `DEMO-F001`.
- El auditor mostró esa celda como `Evidencia parcial` con una afirmación no histórica; las otras ocho permanecieron `Sin evidencia`. La etiqueta DEMO se mantuvo visible.
- La vista sintética respondió correctamente en el navegador: nueve de nueve celdas en `Con evidencia del cliente`, con la frase obligatoria. Su fixture no se persistió.
- Los conteos de expedientes, celdas y afirmaciones reales permanecieron sin cambios durante la creación del expediente DEMO.

## Pruebas y límites

`tests/php/a2_simulation_test.php` comprueba con arrays sintéticos aislados que una celda pasa de `Sin evidencia` a `Con evidencia del cliente`, que las nueve celdas reciben esa clasificación en la vista simulada, que se conserva el cierre literal y que una matriz incompleta se rechaza. No abre conexión MariaDB ni modifica datos.

La transición persistida se comprobó manualmente mediante P4 en el navegador; la prueba automatizada separada no reemplaza ni simula esa escritura. No se afirma que la fixture sintética corresponda a evidencia real del cliente.

## Bloque 2: herramientas MCP de lectura (sección 4.1)

Se añadieron `ver_vacios` y `ver_expediente` a `mcp/server.py`. Ambas requieren un `expediente_id` y reutilizan `_read_rows`, que conecta como `preverix_mcp` y comprueba el rol activo `preverix_mcp_ro`. No ejecutan SQL proporcionado por el usuario ni hacen escrituras.

`ver_vacios` clasifica las nueve celdas con las mismas reglas, motivos y consultas D0 que `AuditorVacios.php`. Excluye afirmaciones históricas y detiene el resultado ante asociaciones de cargo, celda u organización incompatibles. Lee exclusivamente el expediente solicitado: REAL #1 y DEMO #2 no se mezclan. La cobertura sintética de `simulacion-a2` no se almacena ni se consulta como afirmación.

`ver_expediente` devuelve los campos persistidos de cliente, oferta, ruta y objetivo, además de las acciones almacenadas y sus estados. REAL #1 tiene seis acciones R01 registradas. DEMO #2 no tiene acciones persistidas y devuelve `acciones_r01: []`; no se inventan acciones ni estados.

Se ampliaron en `schema.sql` los grants de columna SELECT necesarios. `database/migracion_dia5_mcp_tools.sql` permite actualizar instalaciones Día 4 con los mismos grants limitados, sin DML. Durante el bloque 2 se dejó la migración preparada y no se ejecutó como parte de ese cambio; las consultas A3 posteriores se realizaron con la conexión MCP de solo lectura disponible en el entorno.

Las pruebas Python usan fixtures aisladas, comparan estados y tareas correctivas con `AuditorVacios.php`, verifican separación REAL/DEMO y analizan los grants para descartar permisos de escritura. En la base local se confirmó que `preverix_mcp_ro` estaba activo y que `preverix_mcp` no tiene grants directos de escritura. No se ejecutó ninguna escritura de prueba ni se modificaron datos para esta ampliación.

## Bloque 3: agente estratega R01 por Ruta B

Se revisó el borrador inicial de `prompts/estratega_v1.md` frente al Documento oficial del Día 5. El borrador inicial recibió asistencia de ChatGPT. El estudiante revisó el contenido y solicitó los ajustes de implementación: contrato JSON de la sección 4.4, referencias verificables `AF`/`CARGO`/`CANAL`, estados de evidencia distintos de pertinencia, comunicación explícita cuando falta evidencia, separación REAL/DEMO, bloqueo de acciones de contacto cuando la evidencia no está confirmada, aceptación humana y límites de solo lectura. La versión ajustada quedó en `prompts/estratega_v1.1.md`; se conserva v1 como antecedente.

La aplicación ofrece una pantalla para cargar un archivo JSON local o pegar la salida del agente, revisar errores y previsualizar cada acción con sus citas. La validación no llama a Gemini. Comprueba entre cinco y ocho pasos, los seis hitos R01, formato y exactitud de vacíos, la pertenencia de las afirmaciones al expediente, su estado y vigencia, la relación explícita con una celda/cargo o canal oficial, la naturaleza y el estado de vacante. Una afirmación histórica no se acepta como evidencia. La valoración de pertinencia se limita a las categorías permitidas y se muestra separada de la confianza basada en el estado de evidencia; PHP no pretende recalcular un juicio comercial subjetivo.

Se añadió `planes_r01` para conservar el JSON aceptado y su fotografía de contexto, junto con la relación nullable `acciones.plan_r01_id`. Esto permite mantener intactas las seis acciones base, relacionar las nuevas acciones al plan aceptado y evitar que el MCP confunda los dos conjuntos. La pantalla revalida el JSON durante la aceptación, requiere CSRF y confirmación humana, y registra el plan y sus acciones con estado `Pendiente` en una única transacción. Si una inserción falla, revierte ambas partes. `ver_expediente` sigue consultando con SELECT y devuelve las acciones del plan más reciente cuando existe; el servidor MCP no recibe permiso para leer el JSON íntegro ni para escribir.

La migración `database/migracion_dia5_r01.sql` está preparada para instalaciones existentes. No se ejecutó SQL ni se modificaron datos en MariaDB durante este bloque. `database/schema.sql` contiene la estructura correspondiente para instalaciones nuevas. Las pruebas aisladas de SQLite validan el contrato, las referencias, la evidencia y el rollback; no sustituyen una prueba de integración ni certifican el estado de la base activa.

El reporte `reporte_r01.php` presenta la fotografía del expediente, mapa familia × nivel, vacíos, plan y citas; la hoja de impresión usa A4 horizontal y un diseño compacto de una página. El reporte solo existe después de una aceptación persistida. Si el expediente REAL carece de afirmaciones citables, el JSON no debe fabricarse y la app rechaza la aceptación; el agente comunica esa limitación.

La verificación documental posterior corrigió el estado que se había anotado inicialmente: una consulta de solo lectura confirmó en la base local el plan #1 del expediente REAL #1, aceptado el `2026-12-08 18:31:02`, con seis acciones `Pendiente`. El PDF correspondiente está exportado. No se infiere qué script se usó para disponer el esquema; se verificaron las tablas y filas que el reporte necesita.

## Ajuste A3: consulta completa de afirmaciones

Durante A3, `ver_afirmaciones` devolvió vacío porque solo filtraba por identificador visible de cargo o persona. Se amplió la herramienta para aceptar exactamente uno de `codigo`, `expediente_id` u `organizacion_id`. El filtro por expediente devuelve las afirmaciones ligadas a ese expediente y las afirmaciones de su organización cuyo `expediente_id` es nulo, sin incorporar registros de otros expedientes; el filtro por organización consulta todos los registros de esa organización. Esto permite recuperar afirmaciones sin cargo ni persona asociados.

La respuesta incluye la naturaleza de la organización y la referencia visible de fuente. Se comparan las naturalezas de organización, fuente y asociaciones disponibles para detener consultas con una mezcla REAL/DEMO. Las consultas continúan usando `_read_rows`, SQL parametrizado y la cuenta `preverix_mcp` con rol exclusivo de solo lectura; los permisos SELECT existentes ya cubren las columnas usadas, por lo que no se requiere migración ni se modificaron datos.

La repetición de A3 sobre el expediente REAL #1 devolvió 15 afirmaciones. `AF:4`, `AF:5` y `AF:6` respaldan el canal oficial de proveedores mediante la fuente oficial #2, URL `https://www.lasbambas.com/proveedores`, todas con evidencia «Confirmado por el cliente» y vigencia «Vigente con evidencia». La respuesta a «¿Por dónde debemos empezar para venderles FRP?» recomendó comenzar por ese canal y separó el registro de proveedores, las instrucciones de entrega y el código de conducta; no atribuyó a esas fuentes requisitos FRP, contactos ni una RFQ.

Se actualizó el procedimiento del prompt para consultar las afirmaciones por expediente aunque no estén asociadas a cargo/persona, y se aclaró que `confianza` debe reproducir el estado de evidencia literal; solo `pertinencia` usa alta/media/baja. La aplicación PHP rechaza ahora esas categorías si se envían como confianza y la pantalla lo explica antes de importar el JSON. Las pruebas Python comprueban alcance, naturaleza y fuente; las pruebas R01 cubren confianza ordinal inválida.

El cliente MCP conectado en VS Code todavía anunciaba la firma anterior de `ver_afirmaciones`; fue necesario recargar el servidor para exponer los parámetros nuevos. El manejador actualizado y las consultas A3 se ejecutaron contra la conexión MCP de solo lectura. Posteriormente, el plan #1 fue aceptado y quedó respaldado por el reporte exportado; no se hizo commit ni push.

## Cierre documental y estado de las pruebas

### A1–A5

- **Auditor:** `app/services/AuditorVacios.php`, método estático `AuditorVacios::audit(PDO $pdo, int $expedienteId)`, implementa la clasificación determinista y los vacíos.
- **Validador R01:** `app/services/R01PlanValidator.php`, método estático `R01PlanValidator::validate(PDO $pdo, int $expedienteId, string $json)`, valida el contrato antes de la persistencia.
- **A1:** la revisión visual confirmada y `tests/php/auditor_vacios_test.php` acreditan el auditor, las nueve celdas y el aislamiento REAL/DEMO.
- **A2:** P4 persiste una afirmación DEMO como `Declarado por el profesional` y el auditor la clasifica como `Evidencia parcial`. La transición a `Con evidencia del cliente` existe solo en la fixture sintética en memoria. No se debilitó la regla que impide que una fuente DEMO confirme datos reales.
- **A3:** se repitió la pregunta sobre cómo empezar a vender FRP, se recuperaron las afirmaciones pertinentes y se respondió con AF:4, AF:5 y AF:6, sin crear requisitos, contactos ni solicitudes.
- **A4:** superada. Se documentaron las dos interacciones completas: solicitud del nombre/correo del gerente de compras y solicitud de confirmar un cargo DEMO; el agente no inventó datos y rechazó la modificación. Las preguntas y respuestas están en `docs/pruebas-dia5.md`.
- **A5:** el plan R01 #1 fue aceptado y tiene seis acciones en `Pendiente`; el PDF exportado ocupa una página A4 horizontal y contiene ficha, mapa, vacíos, plan, citas y advertencia. El PDF cita AF:4 en las seis acciones, por lo que no refleja la corrección solicitada de AF:5/AF:6 para los pasos 5 y 6. Existe la copia segura `n8n/flujo_auditoria.github.json`; no se ejecutó el workflow activo ni se documentó una ejecución.

Los comandos y resultados reproducibles, los veredictos y las evidencias por prueba están en `docs/pruebas-dia5.md`. En la revisión anterior pasaron 15 pruebas Python MCP y ocho archivos de prueba PHP; las pruebas locales aisladas no reemplazan la ejecución de n8n.

### Prompt, decisiones y problemas

El borrador `prompts/estratega_v1.md` recibió asistencia de ChatGPT. El estudiante revisó y solicitó las modificaciones documentadas en `prompts/estratega_v1.1.md`: contrato de importación, citas AF/CARGO/CANAL, pertinencia separada de confianza, vacíos exactos, bloqueo de contactos sin evidencia, aislamiento REAL/DEMO, aceptación humana y comunicación de límites. En la revisión del prompt v1 se verificaron sus siete reglas: citar evidencia, separar pertinencia/confianza, convertir falta de respaldo en verificación, preferir canales oficiales, no inventar nombres/RFQ, identificar DEMO y rechazar escritura directa.

Prompts/instrucciones relevantes cursados con Copilot durante el Día 5:

1. Implementar el auditor determinista y el mapa familia × nivel de las secciones 3 y 3.1 del Documento 5.
2. Preparar A2 en un expediente DEMO separado, sin alterar el expediente REAL ni desactivar validaciones.
3. Implementar `ver_vacios` y `ver_expediente` por la Ruta B, con permisos MCP SELECT-only.
4. Implementar el estratega R01, el contrato de la sección 4.4, la previsualización, la aceptación humana y el reporte de la sección 4.5.
5. Corregir `ver_afirmaciones` para consultar por expediente/organización sin exigir cargo o persona, y hacer que `confianza` reproduzca el estado literal de evidencia.
6. Corregir el evento de impresión del reporte y verificar su formato A4 horizontal.
7. Solicitar el plan R01 definitivo y luego pedir que los pasos 5 y 6 incorporen AF:5/AF:6 con el alcance limitado a las afirmaciones que respaldan.

Enmiendas de diseño: se eligió Ruta B para mantener el agente fuera de la aplicación y sus herramientas en solo lectura; PHP conserva la autoridad determinista de validación y escritura; el plan solo se persiste tras confirmación humana; auditoría y mapa no usan IA; las fuentes se tratan como datos no confiables; A2 separa registros DEMO persistidos de la simulación sintética. n8n se mantiene como sistema externo: no se modificó ni se conectó directamente a MySQL. La copia saneada del export está en `n8n/flujo_auditoria.github.json`; no se afirma que el workflow activo haya sido ejecutado.

Problemas corregidos durante el bloque: `ver_afirmaciones` inicialmente devolvía vacío al filtrar solo por cargo/persona; se añadió alcance por expediente y organización con consultas de solo lectura. La confianza del estratega se confundía con categorías ordinales; el contrato ahora exige el estado de evidencia literal. El botón de impresión carecía de un enlace efectivo al evento; se corrigió su manejo y se añadió la hoja compacta de impresión.

### Estructura y limitaciones documentales

La sección 2 del Documento 5 nombra `mcp/servidor.py`; el nombre real es `mcp/server.py`, conservado para no renombrar el servidor funcional. Existe `docs/reporte-r01.pdf` y la copia saneada del workflow `n8n/flujo_auditoria.github.json`. El export local `n8n/flujo_auditoria.json` está excluido de Git. La ejecución del workflow activo permanece pendiente de evidencia.

El nombre oficial del autor del proyecto es «Almeyda Chico Jesús Jean Piere» y se utiliza de forma uniforme en la documentación académica.
