# PREVERIX

## Propósito del producto

PREVERIX es un motor de inteligencia comercial B2B diseñado para apoyar una prospección comercial responsable dirigida a organizaciones de sectores industriales. El proyecto corresponde a una modalidad individual desarrollado por Almeyda Chico Jesús Jean Piere en el marco del curso de Inteligencia Artificial de la Universidad Nacional de Cañete, bajo la dirección de la Dra. Amanda Durán Carhuamaca.

El caso inicial se concentra en un proveedor de productos de plástico reforzado con fibra de vidrio (FRP/PRFV), específicamente rejillas, plataformas y tuberías. Como cliente objetivo se define a Minera Las Bambas, ubicada en Perú. No se registrará información comercial no documentada sobre dicha organización, y no se afirmará que exista una relación comercial previa: según el alcance entregado, el proveedor nunca le ha vendido.

## Usuario objetivo

El usuario principal es el equipo comercial del proveedor. PREVERIX debe ayudarle a organizar evidencia verificable, mantener trazabilidad y preparar información para decisiones de prospección sin presentar datos no validados como hechos.

## Problema que resuelve

El usuario necesita convertir fuentes comerciales públicas o autorizadas en información estructurada y utilizable. El problema central es evitar que una fuente ambigua, desactualizada o manipulada genere afirmaciones falsas sobre una organización, cargo, persona, vínculo o dato comercial.

El PMV busca reducir ese riesgo mediante separación de entidades, estados de evidencia y vigencia, trazabilidad de fuentes y versiones de corrección.

PREVERIX trabaja con cinco verbos:

- **Descubrir:** identificar la organización, sus sedes, sus áreas y los cargos pertinentes para la oferta.
- **Verificar:** evaluar cada dato por separado, considerando su fuente, autor, fecha y vigencia.
- **Auditar:** contrastar lo planificado con lo registrado y declarar los vacíos.
- **Orientar:** recomendar a quién acudir, por qué canal y con qué mensaje, separando pertinencia comercial de confianza en la evidencia.
- **Actuar:** dar seguimiento mediante acciones, respuestas e hitos hasta la primera cotización.

## Objetivos

1. Representar organizaciones y sus datos comerciales de forma trazable.
2. Distinguir organización, cargo, persona, vínculo, fuente y afirmación.
3. Registrar origen, fechas y estados de cada afirmación.
4. Permitir correcciones sin destruir ni sobrescribir versiones anteriores.
5. Mantener una operación segura con datos simulados claramente identificados.
6. Apoyar la consulta comercial sin automatizar decisiones ni relaciones comerciales no verificadas.

## Rutas R00 y R01

- **R00 — Conocer la organización:** esta ruta busca comprender la organización objetivo mediante un expediente trazable. R00 se alcanza cuando se identifica un cargo o canal pertinente para iniciar una relación comercial.
- **R01 — Conseguir mi primera cotización:** esta ruta busca obtener una solicitud de cotización real. R01 se alcanza cuando se recibe la primera RFQ por vía oficial.

Ambas rutas mantienen la separación entre evidencia, propuesta de IA y hecho confirmado. El modelo de inteligencia artificial puede proponer información, pero no convierte automáticamente sus inferencias en hechos confirmados.

## Seis componentes del PMV

El alcance del PMV está limitado a los siguientes seis componentes:

1. **Ficha de expediente:** presentación organizada del conocimiento disponible sobre la organización objetivo.
2. **Base de evidencias:** registro trazable de fuentes y afirmaciones con estados de evidencia y vigencia.
3. **Directorio y mapa:** representación de personas, cargos, vínculos y canales relevantes.
4. **Extractor con IA:** transformación asistida de fuentes aprobadas en propuestas estructuradas.
5. **Auditor:** revisión de consistencia, origen, vigencia y correcciones de la información.
6. **Agente estratega:** apoyo estratégico para ordenar acciones comerciales dentro de R00 y R01.

Estos componentes funcionales no se confundirán con las entidades de la base de datos. Organización, cargo, persona, vínculo, fuente, afirmación, expediente, celda de matriz y acción son entidades obligatorias separadas.

En el Día 4, el Extractor propone datos con el contrato JSON oficial; un verificador determinista, nunca el modelo, decide estados, aceptación, descarte e idempotencia. La pantalla de extracción amplía el componente existente y no agrega un séptimo componente.

## Funcionalidades excluidas

- Búsqueda automática masiva en internet.
- Extracción de datos de redes sociales.
- Generación de correos.
- Envío automático de mensajes.
- Cuentas de varios clientes.
- Pagos.
- Consulta no autorizada o extracción masiva de datos personales.
- Campos de correo o teléfono personal para personas reales o simuladas.
- Suposiciones sobre Minera Las Bambas sin fuente verificable.
- Scraping agresivo, evasión de controles o recopilación fuera de términos autorizados.
- Ejecución autónoma de operaciones comerciales o envíos externos.
- Sustitución de fuentes por resultados generados por IA.
- Sobrescritura de afirmaciones corregidas.
- Ampliación a otros productos, clientes, componentes o canales fuera del PMV.