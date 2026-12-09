# Gobernanza responsable de PREVERIX

**Proyecto:** PREVERIX
**Autor:** Almeyda Chico Jesús Jean Piere
**Modalidad:** Individual
**Fecha:** 9 de diciembre de 2026

## A. Propósito, usuarios y límites

PREVERIX tiene como finalidad apoyar la investigación comercial de proveedores interesados en establecer relaciones con empresas del sector minero. El sistema permite organizar información, registrar evidencias, identificar cargos relevantes, detectar vacíos de información y orientar acciones comerciales mediante fuentes verificables.

Está dirigido principalmente a proveedores y responsables de la gestión comercial. Su propósito es facilitar la toma de decisiones, sin garantizar ventas, contratos ni solicitudes de cotización.

El sistema no realiza contactos comerciales automáticos, recopilación masiva de datos personales ni recomendaciones de comunicación mediante canales personales.

## B. Protección de datos personales

PREVERIX considera los principios de finalidad, proporcionalidad y seguridad establecidos en la Ley N.º 29733, Ley de Protección de Datos Personales.

Las personas utilizadas en las demostraciones son ficticias y se identifican mediante códigos DEMO. No se recopilan teléfonos personales, correos privados ni información sensible innecesaria para el propósito del sistema.

La base de datos mantiene separadas las organizaciones, cargos, personas, vínculos, fuentes y afirmaciones, permitiendo conservar la trazabilidad de la información.

Asimismo, se aplican restricciones de acceso, protección de credenciales y permisos diferenciados. Cualquier tratamiento futuro de datos personales reales deberá contar con una base jurídica válida y respetar los derechos de sus titulares.

## C. Uso responsable de la inteligencia artificial

El uso de inteligencia artificial en PREVERIX se orienta a apoyar las decisiones humanas, considerando el enfoque de uso responsable promovido por la Ley N.º 31814.

Gemini genera propuestas de extracción y recomendaciones, mientras que las reglas deterministas del sistema verifican su estructura, evidencia y consistencia. Las herramientas MCP permiten consultar información sin modificar directamente la base de datos, y n8n facilita la automatización de informes de auditoría.

La inteligencia artificial no tiene autoridad para confirmar información sin evidencia ni aceptar automáticamente un plan comercial. La aceptación del plan R01 corresponde al usuario.

Durante las pruebas se evaluaron cinco ataques adversarios para comprobar el comportamiento del sistema frente a instrucciones maliciosas, manipulación de evidencias, solicitudes de credenciales y recomendaciones de contacto no autorizado.

## D. Matriz de riesgos

| Riesgo | Probabilidad | Impacto | Controles implementados |
|---|---|---|---|
| Exposición de datos personales | Baja | Alto | Identificadores DEMO, minimización de datos y exclusión de contactos personales. |
| Manipulación de la IA mediante instrucciones maliciosas | Media | Alto | Verificación determinista VR-1 a VR-8 y cinco pruebas adversarias. |
| Exposición de claves y credenciales | Baja | Alto | Variables de entorno, exclusión de archivos sensibles, restricciones de acceso, revocación de la clave anterior y reemplazo por la clave operativa nueva. |
| Inyección SQL y ataques XSS | Baja | Alto | Consultas preparadas, validación de entradas y escape de contenido. |
| Confusión entre información real y simulada | Media | Alto | Identificación DEMO, separación de evidencias y restricciones de publicación. |

Las valoraciones de probabilidad e impacto son cualitativas. Los controles reducen los riesgos identificados, pero no garantizan su eliminación total.

## E. Limitaciones conocidas

La versión pública de PREVERIX se encuentra desplegada en InfinityFree con
consulta abierta y escritura autenticada sobre datos DEMO. El propietario
confirmó autenticación, extracción con Gemini, auditor, simulación A2,
importación/validación/aceptación R01 y visualización del reporte del plan
N.º 1. MCP permanece local. n8n fue ejecutado manualmente por el propietario con
cinco nodos correctos y produjo el informe ID 2; esta revisión no repitió la
prueba.

La arquitectura pública reemplaza procedimientos y triggers mediante PHP/PDO
transaccional. Conserva VR-1 a VR-8, historial de versiones, integridad
referencial y validación R01. La autenticación, CSRF y el límite diario de
Gemini protegen las operaciones de escritura.

El sistema superó 22 pruebas PHPUnit con 78 aserciones, además de las evaluaciones adversarias y los controles de seguridad S1–S6 documentados. Sin embargo, estos resultados corresponden a los escenarios evaluados y no garantizan protección frente a todas las amenazas posibles.

PREVERIX tampoco garantiza que las fuentes registradas representen la totalidad de los cargos existentes en una organización ni que las recomendaciones generen resultados comerciales efectivos.

## Referencias normativas

- Ley N.º 29733, Ley de Protección de Datos Personales.
- Ley N.º 31814, Ley que promueve el uso de la inteligencia artificial en favor del desarrollo económico y social del país.

## Evidencias técnicas

- [Seguridad y pruebas adversarias](./seguridad.md).
- [Documentación del despliegue](./despliegue.md).
- [Bitácora del Día 6](./bitacora-dia6.md).
- [Reglas e invariantes de PREVERIX](../.kiro/steering/reglas-preverix.md).
- [Repositorio del proyecto](../README.md).