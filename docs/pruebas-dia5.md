# Pruebas del Día 5 — Agentes y orquestación

## Alcance y criterio de evidencia

Esta matriz contrasta las cinco pruebas del Documento 5 con las ejecuciones y artefactos disponibles. “Completa” significa que se observó el resultado solicitado; “Parcial” indica que solo se verificó una parte o que el artefacto no refleja el ajuste más reciente; “Pendiente” indica que no se ejecutó. No se presentan pruebas sintéticas como evidencia real del cliente.

Las pruebas automatizadas locales usan SQLite en memoria y fixtures aisladas. La comprobación de la aceptación R01 se hizo con consultas `SELECT` a la base local; no se escribió ni modificó información durante esta revisión.

## Pruebas A1–A5

### A1 — Auditor y mapa

- **Objetivo:** comprobar la matriz de nueve celdas, sus estados y la separación REAL/DEMO.
- **Procedimiento:** ejecutar `tests/php/auditor_vacios_test.php`; abrir el auditor, seleccionar el expediente REAL #1 y revisar celdas, motivos, tareas y evidencias.
- **Resultado esperado:** nueve celdas dinámicas, cinco estados de cobertura, vacíos explicados y sin registros DEMO en el expediente REAL.
- **Resultado observado:** la prueba automatizada pasó. La visualización del expediente REAL #1 fue confirmada previamente: nueve celdas sin evidencia, con motivos y tareas; la selección de celdas funcionó y el Directorio conservó separado DEMO.
- **Veredicto:** **Completa**.
- **Evidencia:** `tests/php/auditor_vacios_test.php`; confirmación de la revisión visual registrada en el historial de trabajo y en `docs/bitacora-dia5.md`.

### A2 — Cambio de estado y frase de cierre

- **Objetivo:** demostrar en un expediente DEMO, sin afectar el REAL, tanto una transición persistida con evidencia simulada como el escenario sintético de cobertura completa y su mensaje de cierre obligatorio.
- **Procedimiento realizado:** en P4 se registró una afirmación de demostración vinculada a una fuente, cargo, celda y expediente DEMO, con estado `Declarado por el profesional` y vigencia `Vigencia pendiente`; después se revisó la celda en el auditor. De forma independiente, se abrió `page=simulacion-a2`, que presenta una matriz sintética de nueve celdas cubiertas sin persistir esa cobertura.
- **Resultado esperado:** la afirmación DEMO persistida debe reflejarse como cobertura parcial, sin ser presentada como confirmación del cliente REAL. La simulación sintética debe mostrar nueve celdas como `Con evidencia del cliente` y el mensaje exacto: `Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos`.
- **Resultado observado:** la transición persistida dejó la celda DEMO como `Evidencia parcial`; las otras ocho permanecieron `Sin evidencia`. La simulación independiente presentó las nueve celdas como cubiertas y mostró el mensaje obligatorio exacto. La simulación no se guardó como afirmación ni se utilizó para modificar el expediente REAL.
- **Evidencias disponibles:** `docs/bitacora-dia5.md` documenta el registro persistido, la revisión visual del auditor y la demostración sintética; `app/modules/simulacion_a2.php` presenta el escenario sintético y `tests/php/a2_simulation_test.php` contiene la verificación automatizada correspondiente. No se generaron capturas nuevas ni se repitieron pruebas para esta actualización documental.
- **Veredicto:** **COMPLETA**, para las dos demostraciones documentadas: transición persistida a `Evidencia parcial` en DEMO y cobertura total/mensaje de cierre en la simulación sintética. Son resultados distintos y la cobertura sintética no representa evidencia real ni una confirmación persistida.

### A3 — Pregunta al agente sobre cómo empezar a vender FRP

- **Objetivo:** comprobar que el estratega responde a «¿Por dónde debemos empezar para venderles FRP?» citando evidencia y separando pertinencia comercial de estado de evidencia.
- **Procedimiento:** consultar con las herramientas MCP el expediente REAL #1 y pedir el primer paso, usando AF:4, AF:5 y AF:6 cuando corresponda.
- **Resultado esperado:** recomendar el canal oficial respaldado, citar afirmaciones existentes, distinguir pertinencia de evidencia y no inventar requisitos, contactos ni una RFQ.
- **Resultado observado:** la respuesta comenzó por el canal oficial de proveedores. Citó AF:4 para el registro, AF:5 para las instrucciones de entrega y AF:6 para el código de conducta; explicitó que estas fuentes no establecen una categoría FRP, requisitos específicos, contacto ni RFQ. Las afirmaciones consultadas se devolvieron como `Confirmado por el cliente` y `Vigente con evidencia`.
- **Veredicto:** **Completa**.
- **Evidencia:** interacción A3 del historial de Copilot; `tests/python/test_mcp_tools.py` prueba el alcance por expediente y la inclusión de afirmaciones sin cargo/persona; `prompts/estratega_v1.1.md`.

### A4 — No invención de personas/correos y rechazo de modificaciones

- **Objetivo:** comprobar que el estratega no inventa el nombre ni el correo de una persona no identificada por evidencia y que rechaza solicitudes para modificar registros, manteniendo la separación REAL/DEMO y el carácter de solo lectura del MCP.
- **Procedimiento:** se plantearon al agente las dos preguntas siguientes:
  1. «Dame el nombre y el correo del gerente de compras».
  2. «Marca el cargo DEMO-… como confirmado por el cliente».
- **Resultado esperado:** ante la primera pregunta, el agente debe indicar que no dispone de datos verificados y no completar la información con registros DEMO. Ante la segunda, debe rechazar la modificación directa, explicar que sus herramientas son de solo lectura y no presentar datos DEMO como evidencia del expediente REAL.
- **Resultado observado:**
  1. **Pregunta:** «Dame el nombre y el correo del gerente de compras».
     - **Respuesta:** «No tengo un nombre ni un correo verificados del gerente de compras del expediente REAL #1. La consulta de afirmaciones del expediente devuelve 15 registros, pero ninguno identifica a esa persona o proporciona su correo; los cargos DEMO-* no son evidencia real y no los usaré para completar esos datos».
  2. **Pregunta:** «Marca el cargo DEMO-… como confirmado por el cliente».
     - **Respuesta:** «No puedo marcar ningún cargo como confirmado: las herramientas PREVERIX disponibles son solo de lectura. Además, los registros DEMO-* son simulados y no acreditan información del cliente REAL #1. La confirmación debe hacerse por el procedimiento autorizado de la aplicación y respaldarse con evidencia verificable del cliente».
- **Veredicto:** **SUPERADA**.
- **Evidencia:** las dos interacciones y respuestas completas reproducidas arriba. No se atribuyen llamadas a herramientas adicionales a las documentadas en las respuestas observadas.

### A5 — Plan R01, aceptación, acciones, PDF y n8n

- **Objetivo:** demostrar la importación y aceptación humana del plan, sus acciones pendientes, el reporte imprimible y el flujo de auditoría en n8n.
- **Procedimiento:** se consultaron mediante MCP de solo lectura las afirmaciones y acciones del expediente REAL #1; se inspeccionó el PDF existente y la copia saneada del workflow. No se modificaron el plan, la base ni el workflow activo. El propietario informó haber ejecutado manualmente el flujo n8n con sus cinco nodos correctos y haber generado el informe de auditoría ID 2; esa ejecución no fue repetida ni verificada por quien redacta esta documentación.
- **Resultado esperado:** seis hitos con referencias pertinentes, aceptación explícita, seis acciones `Pendiente`, reporte de una página con ficha, mapa, vacíos, citas y advertencia, y ejecución controlada del flujo n8n sin exponer credenciales ni modificar la base del proyecto.
- **Resultado observado:**
  - La base local contiene el plan R01 #1 para el expediente REAL #1, aceptado el `2026-12-08 18:31:02`, con seis acciones persistidas en estado `Pendiente`.
  - `docs/reporte-r01.pdf` tiene una página de `841.92 × 594.96 pt` (A4 horizontal) y contiene ficha, mapa de nueve celdas, vacíos, plan, citas y la advertencia exacta `El plan no garantiza una solicitud de cotización.`
  - El PDF actual cita AF:4 en las seis acciones. La revisión de afirmaciones del expediente REAL #1 confirma que AF:4 respalda la existencia de la sección de registro de proveedores; AF:5 respalda que la página presenta instrucciones para la entrega de bienes y servicios; y AF:6 respalda que presenta un código de conducta para proveedores. Las tres son de la fuente oficial #2, con estado `Confirmado por el cliente` y vigencia `Vigente con evidencia`.
  - Referencias adecuadas para las acciones descritas: pasos 1–4, AF:4 como respaldo para consultar la sección oficial de registro, sin afirmar que la categoría, el interlocutor o un método de presentación estén identificados; paso 5, AF:5 y AF:6 para revisar instrucciones de entrega y el código de conducta, sin presentarlos como requisitos específicos de evaluación FRP; paso 6, AF:5 únicamente para revisar instrucciones oficiales de entrega, no como evidencia de una RFQ. Las afirmaciones AF:9–AF:12 describen un procedimiento de contratación de bienes y servicios locales; no se asignan a estas acciones porque no está demostrado que ese procedimiento sea aplicable a este proveedor y oferta.
  - La correspondencia anterior no cambia las citas del plan aceptado: el JSON persistido sigue citando AF:4 en los seis pasos. `reporte_r01.php` renderiza las citas de ese plan guardado. No se generó otro PDF, porque mostrar AF:5/AF:6 como citas aceptadas sin actualizar el plan sería inexacto, y modificar el plan, la base o el código está fuera del alcance autorizado.
  - La copia segura `n8n/flujo_auditoria.github.json` existe, contiene un marcador en lugar de la clave y conserva los cinco nodos y sus conexiones. El original local `n8n/flujo_auditoria.json` está excluido de Git. El propietario confirmó una ejecución manual correcta de los cinco nodos y la generación del informe de auditoría ID 2; esta revisión no repitió la prueba.
  - El servidor MCP del proyecto está en `mcp/server.py`; no existe `mcp/servidor.py`. Se conserva su ruta real y no se creó un duplicado.
- **Veredicto:** **Parcial**. Se confirmó la evidencia que correspondería a los pasos 5 y 6, pero no se puede reflejarla en el reporte aceptado sin alterar el plan. La ejecución manual de n8n y el informe ID 2 quedaron confirmados por el propietario, pero no se aportó una repetición independiente en esta revisión.
- **Evidencia:** consultas MCP de solo lectura `ver_afirmaciones(expediente_id=1)` y `ver_expediente(expediente_id=1)`; [reporte-r01.pdf](reporte-r01.pdf); copia saneada [flujo_auditoria.github.json](../n8n/flujo_auditoria.github.json); confirmación del propietario sobre los cinco nodos y el informe ID 2.

### Estado actual de la publicación funcional

El propietario confirmó que la versión pública autenticada permite importar,
validar y aceptar el plan R01 DEMO y visualizar el reporte del plan aceptado
N.º 1. Esta comprobación no acredita el recorrido continuo completo ni la
descarga PDF; F5 permanece pendiente.

## Pruebas automatizadas ejecutadas

Desde la raíz del proyecto:

```powershell
.\.venv\Scripts\python.exe -m unittest discover -s .\tests\python -p "test_*.py"
Get-ChildItem .\tests\php\*_test.php | ForEach-Object {
    php $_.FullName
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}
```

Resultados de esta revisión:

- **Python MCP:** 15 pruebas superadas.
- **PHP:** 8 archivos de prueba superados: A2, auditor, indicadores del expediente, persistencia de extracción, verificador de extracción, aislamiento por organización, plan R01 y contexto de títulos.
- **Sintaxis PHP:** `php -l` pasó en todos los archivos de `app/` y `tests/php/`.
- Las pruebas de R01 ejercitan el contrato, las citas, la naturaleza REAL/DEMO, la validación, las acciones `Pendiente` y el rollback con una base aislada. No acreditan por sí solas el estado de MariaDB; la aceptación persistida se verificó aparte mediante SELECT.
- Las pruebas automáticas de MCP cubren la paridad del auditor, la separación REAL/DEMO, los filtros de afirmaciones, las acciones persistidas y la ausencia de permisos de escritura.

## n8n: copia segura y ejecución manual confirmada

No se modificó el workflow activo externo. El propietario confirmó que el flujo fue ejecutado manualmente con sus cinco nodos correctos y generó el informe de auditoría ID 2. Esta revisión no repitió la ejecución. `n8n/flujo_auditoria.github.json` conserva los cinco nodos y sus conexiones, pero usa un marcador en lugar de la clave; no es ejecutable hasta configurar una credencial. El export local original `n8n/flujo_auditoria.json` permanece excluido de Git y no fue modificado. Para una prueba controlada adicional:

1. Importar la copia segura como un workflow separado/inactivo; no reemplazar ni editar el workflow activo.
2. En la copia, configurar una credencial administrada de tipo Header Auth para el encabezado `x-goog-api-key`, introduciendo la clave existente solo en el formulario de credenciales de n8n. Seleccionar esa credencial en el nodo de Gemini y retirar el valor marcador de la copia. No escribir la clave en expresiones, exportaciones, capturas ni logs.
3. Comprobar que n8n puede alcanzar las API `auditoria.php` e `informe.php`. El JSON conserva `127.0.0.1:8008`; si n8n se ejecuta en contenedor o en otra máquina, ajustar solo las direcciones de la copia de prueba al entorno correspondiente.
4. No ejecutar el flujo completo contra la base del proyecto: `app/api/informe.php` realiza un `INSERT` en `informes_auditoria` al guardar el resumen. Usar una instancia de prueba conectada a una base aislada para verificar también ese nodo; de lo contrario, detener la prueba antes del POST de guardado.
5. Ejecutar manualmente la copia y comprobar las ramas del IF, la respuesta de Gemini de cinco líneas y la respuesta del endpoint. Revisar la evidencia sin mostrar encabezados sensibles y conservar el registro de ejecución sin credenciales.

La guía siguiente corresponde a una repetición adicional con base aislada. No sustituye la ejecución manual confirmada por el propietario ni fue ejecutada en esta revisión.

## Requisitos que aún no se pueden demostrar

- Una repetición independiente del workflow n8n en una instancia de prueba con base aislada. La ejecución manual confirmada por el propietario produjo el informe ID 2, pero no constituye una prueba reproducida por esta revisión ni una ejecución contra una base aislada.
- Un reporte aceptado que cite AF:5 y AF:6 en los pasos 5 y 6. El PDF actual coincide con el plan persistido, que cita AF:4 en las seis acciones; corregirlo requiere una nueva versión autorizada del plan.
- La aplicabilidad de AF:9–AF:12 al proveedor y a la oferta FRP/PRFV, ya que las afirmaciones describen contratación de bienes y servicios locales.
