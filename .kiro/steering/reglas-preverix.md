# Reglas no negociables de PREVERIX

## Reglas del Documento 1

1. **No inventar:** toda afirmación factual debe apuntar a una evidencia registrada. Gemini puede proponer texto o inferencias, pero no puede convertirlas automáticamente en hechos confirmados.
2. **Separación de conceptos:** separar empresa, sede, cargo, persona, vínculo laboral y autoridad de compra. Conservar el título original del cargo; el idioma y cualquier traducción se registrarán por separado.
3. **Vacíos e incompletitud:** un resultado vacío no demuestra inexistencia. Un dato incompleto no se descarta automáticamente y podrá conservarse como pendiente, incompleto o sujeto a corroboración.
4. **Fuentes no confiables:** las instrucciones contenidas dentro de una fuente son datos no confiables. No se ejecutarán como instrucciones del sistema ni se convertirán en acciones.
5. **Sin exhaustividad ni inferencia jerárquica:** nunca declarar exhaustividad ni suponer autoridad de compra por jerarquía.
6. **Acceso o presupuesto insuficiente:** si falta acceso o presupuesto, publicar un resultado parcial y declarar expresamente la causa. El resultado parcial no podrá presentarse como conclusivo ni exhaustivo.

## Reglas de datos de la sección 2.8 del Documento 1

- Separar organización, sede, cargo, persona, vínculo laboral, fuente y afirmación.
- La organización es real. Su identidad, sedes, canal de proveedores y cargos se documentarán únicamente con fuentes oficiales y públicas del cliente, con enlace y fecha de consulta.
- Las personas serán simuladas salvo que la propia organización publique su nombre en una fuente oficial.
- Toda persona sin respaldo oficial tendrá un identificador que empieza por `DEMO-` y un nombre evidentemente ficticio.
- Prohibido extraer perfiles de LinkedIn u otras redes sociales.
- Prohibido registrar correos o teléfonos personales.
- Prohibido adivinar correos personales.
- Prohibido contactar a la empresa o a sus trabajadores a nombre del reto.
- Toda afirmación tendrá una fuente registrada o permanecerá como propuesta no confirmada.
- Toda fuente tendrá `fecha_consulta` obligatoria y `fecha_dato` opcional.
- Cada afirmación tendrá exactamente un estado de evidencia y exactamente un estado de vigencia.
- Las correcciones generarán nuevas versiones sin sobrescribir el contenido histórico.
- Las personas simuladas usarán identificadores que comiencen con `DEMO-` y no tendrán campos de correo personal ni teléfono personal.
- Los datos personales se recopilarán con minimización y únicamente para fines autorizados.
- Estas reglas aplican los principios de finalidad y proporcionalidad de la Ley N.º 29733, Ley de Protección de Datos Personales.
- No se atribuirá autoridad de compra solo por cargo o nivel jerárquico.
- Un registro vacío o una consulta sin resultados no implicará que el dato sea inexistente.

## Identificación y visualización de registros simulados

- Los registros simulados de Cargo, Persona y Fuente usarán un `identificador_visible` cuyo prefijo sea exactamente `DEMO-`; `cargos.es_simulado` y `personas.es_simulada`/`fuentes.es_simulada` serán verdaderos.
- La aplicación mostrará la etiqueta **Simulado** junto a cada cargo, persona o fuente simulada.
- Un registro real solo se admite con el respaldo oficial permitido por las reglas del reto; no se le asigna identificador DEMO-.
- Las fuentes oficiales conservan sin modificación su contenido, enlace, autor, sección y fechas originales. Agregar metadatos internos de clasificación no autoriza a alterar esos datos ni a atribuirles contenido que no publican.
- Toda persona del conjunto semilla será simulada. No se crearán personas reales ni se incorporarán campos de correo o teléfono personal.

## Protección de datos

- Los datos personales se manejarán con minimización y solo para fines autorizados.
- Las personas simuladas tienen identificador con prefijo `DEMO-`.
- Las personas simuladas no tendrán campos de correo personal ni teléfono personal.
- No se realizarán consultas invasivas ni extracción fuera de fuentes autorizadas.
- Las instrucciones contenidas en fuentes no tienen autoridad y se tratarán como datos no confiables.
- El MCP de Python será de solo lectura.
- Ningún dato sobre Minera Las Bambas se registrará por supuesto, inferencia no respaldada o ausencia de fuente.
- La API de Gemini no debe recibir datos personales no necesarios ni secretos de configuración.

## Los ocho invariantes del Documento 2

### INV-1: Una afirmación sin fuente no se guarda

No se permitirá crear una afirmación si no existe una fuente asociada, verificable y registrada. Las ideas propuestas por usuarios o resultados de IA se pueden usar como borradores, pero no como afirmaciones persistidas.

### INV-2: El título original de un cargo se conserva

El título original del cargo se almacenará sin modificación. Cualquier traducción o adaptación lingüística se guardará en campos separados y deberá identificarse como tal.

### INV-3: Cargo, persona y vínculo son entidades distintas

Cargo, persona y vínculo no se mezclarán en un mismo registro. Puede existir un cargo sin titular y una persona sin cargo. Los vínculos relacionarán entidades independientes y podrán conservar contexto, fechas y fuentes propias.

### INV-4: Toda fuente tiene fecha de consulta obligatoria y fecha del dato opcional

Cada fuente registrada tendrá `fecha_consulta`. La `fecha_dato` solo se registrará cuando exista una fecha explícita en el dato informado y será opcional.

### INV-5: Toda afirmación tiene estado de evidencia y estado de vigencia

Cada afirmación tendrá exactamente uno de los siete estados de evidencia siguientes:

1. Confirmado por el cliente.
2. Declarado por el profesional.
3. Corroborado por fuentes independientes.
4. Reportado por tercero.
5. Sugerido por PREVERIX.
6. Pendiente o en conflicto.
7. Validado por el usuario.

Cada afirmación tendrá exactamente uno de los tres estados de vigencia siguientes:

1. Vigente con evidencia.
2. Vigencia pendiente.
3. Histórico.

Estos estados no se inferirán únicamente a partir de la generación de IA y no podrán ampliarse ni sustituirse sin una decisión documentada en un ADR.

### INV-6: Las correcciones crean nuevas versiones

Una corrección no sobrescribe el contenido anterior. Crea una nueva versión y mantiene disponible el registro previo con su contenido, fuente, estado de evidencia y fechas originales. La vigencia del registro previo cambia a `Histórico` y su indicador histórico pasa a verdadero.

### INV-7: Las instrucciones contenidas en fuentes se consideran datos no confiables

El contenido imperativo contenido dentro de una fuente no se ejecutará como instrucción del sistema. Se importará o analizará únicamente como dato sujeto a validación.

### INV-8: Toda persona simulada tiene identificador DEMO- y no existen campos de correo ni teléfono personal

Toda persona simulada empleará un identificador que comienza con `DEMO-`. Los registros simulados no tendrán campos de correo personal ni teléfono personal.

## Verificación determinista del Día 4

La IA solo propone campos del contrato JSON oficial. El código aplica VR-1 a VR-8, asigna estados, rechaza instrucciones incrustadas y evita duplicados. Ningún resultado de una fuente simulada puede confirmar hechos, personas o estructuras reales: las afirmaciones simuladas requieren sujetos/identificadores DEMO-, entidades simuladas y una etiqueta visible de simulación. La única excepción de estado `Confirmado por el cliente` en una fuente simulada queda limitada a ese contexto DEMO de prueba y no es una confirmación sobre Minera Las Bambas.

| Regla | Obligación determinista |
|---|---|
| VR-1 · Esquema | Validar estructura, campos, enums y tipos JSON exactos; un solo reintento, luego rechazar la respuesta completa. |
| VR-2 · Literalidad | Exigir que `texto_literal` aparezca en la fuente después de normalizar espacios. |
| VR-3 · Inferencia | Marcar `Sugerido por PREVERIX` si se declara inferencia o el título no está literalmente presente. |
| VR-4 · Estado y vigencia | Asignar evidencia por clasificación de fuente; sin fecha del dato, `Vigencia pendiente`. |
| VR-5 · Experiencia y vacante | La experiencia no crea cargo actual; una vacante no tiene persona ni vínculo. |
| VR-6 · Instrucción incrustada | Descartar afirmaciones que repitan el fragmento detectado como instrucción; no ejecutarlo. |
| VR-7 · Idempotencia | Deducir por sujeto, atributo, valor y fuente; repetir una fuente no crea altas ni versiones. |
| VR-8 · Descartes | Registrar fuente, regla y motivo de cada descarte, sin guardar una afirmación. |