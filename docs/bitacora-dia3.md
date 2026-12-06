# Bitácora PREVERIX — Día 3

**Modalidad:** Individual<br>
**Autor:** Almeyda Chico Jesús Jean Piere<br>
**Universidad:** Universidad Nacional de Cañete<br>
**Curso:** Inteligencia Artificial<br>
**Docente:** Dra. Amanda Durán Carhuamaca<br>
**Entorno informado:** Visual Studio Code, GitHub Copilot Agent, XAMPP, PHP 8.2.12 y MariaDB 10.4.32 en el puerto 3307.
**Alcance:** preparación de la base de evidencias e implementación de P1, P2, P3 y P4. Gemini, MCP y n8n no se integraron.

## A. PROMPTS

### Herramienta

Trabajamos en Visual Studio Code con GitHub Copilot Agent, tal como indica el documento del Día 3. Los prompts que siguen se transcriben del historial disponible. No se reconstruyen los textos que no se recuperaron.

### Esquema

**Prompt de generación empleado: pendiente de recuperación.** En el historial disponible aparecen la preparación del diseño y las revisiones del esquema, pero no se recuperó el texto literal de la instrucción que generó `database/schema.sql`.

El reto contiene esta plantilla oficial. Se incluye como referencia del documento, no como prueba de que se haya utilizado literalmente:

> Lee .kiro/specs/preverix-pmv/design.md y .kiro/steering/reglas-preverix.md. Genera database/schema.sql para MySQL sobre XAMPP con las nueve entidades del diseño.
> Haz cumplir en la base, con restricciones, los invariantes INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8, con estos mecanismos: [tabla de la sección 3.1].
> No agregues tablas ni campos que no estén en el diseño. Antes de escribir el archivo, lista cada invariante con la restricción que usarás y espera mi confirmación.
> Si al construir se descubre que el diseño estaba incompleto o equivocado, se corrige design.md y el cambio se declara como enmienda en la bitácora. No se cambia el diseño en silencio.

### Semillas

El prompt principal recuperado para generar `database/seed.sql` fue:

```text
Continuamos con la implementación del Día 3 de PREVERIX.

ESTADO REAL:
- PHP 8.2.12.
- MariaDB 10.4.32.
- XAMPP, puerto 3307.
- Base de datos preverix_db instalada.
- 12 tablas creadas.
- 5 triggers creados.
- Procedimiento registrar_version_afirmacion creado.
- Rol preverix_app configurado.
- Permiso EXECUTE asignado.
- Todavía no se han ejecutado pruebas funcionales.

Lee nuevamente:
- Reto-PREVERIX-Dia3.docx.
- docs/D0.pdf.
- Los documentos originales del Día 1 y Día 2.
- Los cuatro archivos Steering.
- requirements.md.
- design.md.
- tasks.md.
- Ambos ADR.
- database/schema.sql.

OBJETIVO:
Crear únicamente database/seed.sql, respetando el esquema instalado y las exigencias del Día 3.

FUENTES OFICIALES VERIFICADAS:

FUENTE 01:
Título: Conociendo a Las Bambas.
Autor: Las Bambas.
URL:
https://www.lasbambas.com/seccion-acerca-de-las-bambas-conociendo-a-las-bambas
Fecha de consulta: 2026-12-06.
Datos respaldados:
- Ubicación en Apurímac, Perú.
- Provincias de Cotabambas y Grau.
- Yacimientos Ferrobamba, Chalcobamba y Sulfobamba.

FUENTE 02:
Título: Proveedores.
Autor: Las Bambas.
URL:
https://www.lasbambas.com/proveedores
Fecha de consulta: 2026-12-06.
Datos respaldados:
- Existencia de una sección de registro de proveedores.
- Instrucciones para la entrega de bienes y servicios.
- Código de conducta para proveedores.

FUENTE 03:
Título: Las Bambas.
Autor: MMG Limited.
URL:
https://www.mmg.com/operations/las-bambas/
Fecha de consulta: 2026-12-06.
Datos respaldados:
- MMG es el operador de Las Bambas.
- Inicio de producción comercial en 2016.
- Mina de cobre a cielo abierto.

No inventar fechas exactas de publicación o del dato.
Cuando la fecha exacta sea desconocida, utilizar NULL.
Conservar el año conocido en el valor de la afirmación.

No considerar estas publicaciones automáticamente
como fuentes independientes entre sí.

CANTIDADES MÍNIMAS:

- 1 organización real.
- 3 fuentes oficiales reales.
- 3 fuentes simuladas.
- 10 cargos.
- 8 personas ficticias.
- 8 vínculos.
- 25 afirmaciones.
- 9 celdas de matriz.
- 1 expediente.
- 6 acciones, todas pendientes.

CARGOS SIMULADOS PROPUESTOS:

DEMO-C001: Gerente de cadena de suministro.
DEMO-C002: Jefe de logística.
DEMO-C003: Supply Chain Analyst.
DEMO-C004: Gerente de compras.
DEMO-C005: Jefe de adquisiciones.
DEMO-C006: Procurement Specialist.
DEMO-C007: Gerente de materiales.
DEMO-C008: Jefe de almacén.
DEMO-C009: Analista de inventarios.
DEMO-C010: Especialista de contratos.

Los cargos en inglés deben conservar:
- Título original.
- Idioma original.
- Traducción en español separada.

PERSONAS:
Crear ocho personas completamente ficticias.
Utilizar identificadores DEMO-.
No usar nombres de trabajadores reales.
No almacenar correos ni teléfonos personales.

FUENTES SIMULADAS:
Crear tres documentos demostrativos ficticios.
Identificarlos con DEMO-.
No utilizar enlaces oficiales para respaldar datos inventados.
No inventar páginas web reales.

CASOS OBLIGATORIOS:
- Al menos dos cargos sin titular.
- Al menos dos personas sin cargo conocido.
- Ocho vínculos compatibles con estos casos.
- Dos cargos con título original en inglés.
- Al menos tres afirmaciones de organización
  respaldadas por fuentes oficiales.
- Una afirmación con dos versiones.
- Versión anterior marcada como Histórico.
- Diferenciación entre Confirmado por el cliente
  y Sugerido por PREVERIX.
- Registros simulados claramente identificados.

AFIRMACIONES:
Utilizar exclusivamente los estados de evidencia
y vigencia aprobados en el diseño.

Las afirmaciones simuladas no deben presentarse
como hechos reales confirmados por Las Bambas.

Utilizar registrar_version_afirmacion para
crear afirmaciones y realizar correcciones,
respetando su firma y sus parámetros reales.

No desactivar restricciones, triggers ni
claves foráneas para facilitar la inserción.

EXPEDIENTE:
Mantener las decisiones originales de D0.
Oferta de productos FRP/PRFV.
R00 y R01 independientes.
No inventar una RFQ.
No marcar R01 como conseguido.

MATRIZ:
Crear las nueve celdas con las familias, niveles,
prioridades y aplicabilidad definidas en D0.

ACCIONES:
Crear seis acciones pertinentes al expediente.
Todas deben tener estado pendiente.
No afirmar que se contactó con la empresa.

COMPATIBILIDAD:
MariaDB 10.4.32.
Utilizar las columnas y relaciones exactas
de database/schema.sql.

No crear nuevas tablas ni columnas.
No modificar schema.sql.
No modificar completar_schema.sql.
No modificar D0.pdf.
No crear código PHP.
No integrar Gemini, MCP ni n8n.
No ejecutar SQL.
No marcar tareas como completadas.
No realizar commit ni push.

AL TERMINAR:
1. Entregar database/seed.sql.
2. Presentar cantidades por tabla.
3. Identificar las afirmaciones reales y simuladas.
4. Explicar los casos especiales obligatorios.
5. Explicar cómo se crea el historial de versiones.
6. Proponer consultas de verificación sin ejecutarlas.
7. Indicar cualquier incompatibilidad encontrada.
8. Esperar autorización antes de importar.
```

En una revisión posterior se indicó literalmente: «No clasificarla como oficial del cliente únicamente para cumplir el mínimo de tres fuentes oficiales». Por ello, el `seed.sql` final clasifica MMG, MINEM y SENACE como fuentes públicas de terceros respecto de Minera Las Bambas; no las presenta como fuentes oficiales de la organización.

### Aplicación

El prompt marco recuperado para iniciar P1 fue:

```text
Vamos a iniciar la implementación del Día 3 de PREVERIX.

Lee obligatoriamente:
- .kiro/steering/product.md
- .kiro/steering/tech.md
- .kiro/steering/structure.md
- .kiro/steering/reglas-preverix.md
- .kiro/specs/preverix-pmv/requirements.md
- .kiro/specs/preverix-pmv/design.md
- .kiro/specs/preverix-pmv/tasks.md
- docs/D0.pdf

OBJETIVO DE ESTA PRIMERA ETAPA:

Preparar la estructura PHP y construir exclusivamente P1:
Ficha del expediente.

TECNOLOGÍAS:
- PHP 8.2.
- MySQL/MariaDB mediante PDO.
- HTML5.
- CSS3.
- JavaScript sin frameworks.
- XAMPP.

BASE DE DATOS:
- Nombre: preverix_db
- Host: 127.0.0.1
- Puerto: 3307
- No asumir nombres de columnas.
- Inspeccionar schema.sql y utilizar los nombres reales.
- No modificar ni recrear las tablas existentes.

ESTRUCTURA:

app/
  config.example.php
  config.php (local, no subir)
  index.php
  config/
  includes/
  modules/
  assets/
    css/
    js/
    img/

P1 DEBE MOSTRAR:
- Cliente objetivo.
- País.
- Oferta.
- Ruta R00/R01.
- Objetivo.
- Profundidad.
- Modo.
- Formato del reporte.

FUNCIONALIDADES:
1. Consultar el expediente existente.
2. Mostrar sus datos reales desde MariaDB.
3. Permitir editar los campos autorizados.
4. Validar campos obligatorios.
5. Guardar mediante PDO y sentencias preparadas.
6. Mostrar mensajes de éxito y error.
7. Mantener separados los datos de expediente y las afirmaciones.
8. Mostrar claramente que R01 no significa que ya se recibió una RFQ.

DISEÑO VISUAL:
Crear una interfaz profesional, moderna y limpia.
Usar una paleta coherente con PREVERIX.
Diseño adaptable a computadora y móvil.
Menú lateral, encabezado, tarjetas y formularios bien organizados.
No utilizar datos inventados para reemplazar los registros reales.

SEGURIDAD:
- No exponer credenciales.
- config.php debe quedar excluido de Git.
- config.example.php no debe contener contraseñas reales.
- Usar PDO y consultas preparadas.
- Validar entradas del usuario.
- No concatenar entradas directamente en SQL.

RESTRICCIONES:
- No integrar Gemini.
- No integrar MCP.
- No integrar n8n.
- No crear nuevas tablas.
- No modificar schema.sql ni seed.sql.
- No desarrollar P2, P3 ni P4 todavía.
- No marcar tareas como terminadas sin verificar.

Antes de comenzar, presenta la estructura que crearás
y confirma cómo conectarás PHP con la base existente.

Después implementa P1 y explica los archivos modificados,
las líneas donde se aplican las validaciones y cómo probarla.
```

Las pantallas siguientes se solicitaron en prompts separados y acotados. Estos son sus encabezados literales, no la transcripción íntegra: «Vamos a implementar exclusivamente P2: DIRECTORIO de PREVERIX», «Implementaremos exclusivamente P3: DETALLE CON EVIDENCIA de PREVERIX» y «Vamos a implementar exclusivamente P4: REGISTRAR O CORREGIR AFIRMACIONES de PREVERIX». No se fusionan esos encargos en un supuesto prompt único.

## B. TRES EXPLICACIONES

Los fragmentos siguientes se transcriben de `database/schema.sql`. Los puntos suspensivos indican que se muestra solo la parte pertinente; no son instrucciones para ejecutar el fragmento aislado.

### 1. INV-1 — Fuente obligatoria

```sql
CREATE TABLE afirmaciones (
    afirmacion_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id INT UNSIGNED NOT NULL,
    expediente_id INT UNSIGNED NULL,
    fuente_id INT UNSIGNED NOT NULL,
    ...
    CONSTRAINT fk_afirmaciones_fuentes
        FOREIGN KEY (fuente_id) REFERENCES fuentes (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    ...
);
```

`NOT NULL` impide que una afirmación se guarde con la fuente vacía, y la clave foránea impide que apunte a un identificador de fuente inexistente. En palabras sencillas: no basta con escribir un dato; la base exige que quede ligado a una fuente registrada. El formulario también valida esta condición, pero no sustituye la restricción de MariaDB. Fuente: [`schema.sql`](../database/schema.sql#L168).

### 2. INV-3 — Cargo, persona y vínculo separados

```sql
CREATE TABLE cargos (...);
CREATE TABLE personas (...);

CREATE TABLE vinculos (
    vinculo_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    persona_id INT UNSIGNED NOT NULL,
    organizacion_id INT UNSIGNED NOT NULL,
    cargo_id INT UNSIGNED NULL,
    ...
    FOREIGN KEY (persona_id) REFERENCES personas (persona_id),
    FOREIGN KEY (organizacion_id) REFERENCES organizaciones (organizacion_id),
    FOREIGN KEY (cargo_id) REFERENCES cargos (cargo_id)
);
```

La base guarda los cargos en `cargos`, las personas en `personas` y la relación laboral en `vinculos`. Como `cargo_id` admite `NULL`, un vínculo no necesita atribuir un cargo conocido; tampoco se convierte el cargo en un campo de la persona. Así se puede mostrar un cargo sin titular y una persona sin cargo conocido sin afirmar que alguna de esas entidades no exista. Fuente: [`schema.sql`](../database/schema.sql#L50), [`schema.sql`](../database/schema.sql#L79) y [`schema.sql`](../database/schema.sql#L138).

### 3. INV-6 — Corrección mediante versiones

```sql
DECLARE EXIT HANDLER FOR SQLEXCEPTION
BEGIN
    IF v_transaccion_iniciada = 1 THEN
        ROLLBACK;
    END IF;
    RESIGNAL;
END;

START TRANSACTION;
...
INSERT INTO afirmaciones (...);
...
UPDATE afirmaciones
   SET estado_vigencia = 'Histórico',
       es_historico = 1
 WHERE afirmacion_id = p_afirmacion_anterior_id
   AND estado_vigencia <> 'Histórico'
   AND es_historico = 0;
...
COMMIT;
```

`registrar_version_afirmacion` crea una fila nueva y, dentro de la misma transacción, cambia únicamente la vigencia y la marca histórica de la fila anterior. Si falla una operación, el manejador revierte la transacción y propaga el error; no deja una corrección a medias. La aplicación llama al procedimiento y no hace un `UPDATE` directo del contenido de la afirmación. Fuente: [`schema.sql`](../database/schema.sql#L536) y [`schema.sql`](../database/schema.sql#L924).

## C. ESTADO DE TAREAS

El `tasks.md` actual contiene 46 tareas. Solo T-038 y T-045 están marcadas `[x]`; T-041 y T-043 permanecen sin marcar. T-038 corresponde a la plantilla de configuración sin credenciales y a las reglas de exclusión verificadas; T-045 corresponde a esta bitácora, que contiene los cinco bloques solicitados. La presencia de archivos o resultados reportados no basta para completar las demás tareas.

El historial Git consultado con `git log` muestra:

| Commit | Fecha registrada | Mensaje |
|---|---|---|
| `60459db` | 2026-12-06 18:10:36 -05:00 | Implementa PREVERIX Día 3 con base de datos y aplicación P1-P4 |
| `02a7a99` | 2026-12-05 20:51:22 -05:00 | Corrige inconsistencias y mejora la trazabilidad del diseño PREVERIX |
| `4738e2d` | 2026-12-05 20:38:23 -05:00 | Día 2: Especificación y diseño del PMV PREVERIX |

El commit `60459db` incluye los archivos de aplicación y los SQL principales. Su existencia acredita que esos archivos se incorporaron al historial, pero no sustituye pruebas funcionales ni consultas a la base. `docs/validacion.md` es una revisión con corte al 5 de diciembre, anterior a ese commit; sus afirmaciones de estado se deben leer con esa fecha de corte y no como el estado actual.

`docs/validacion.md` se identifica como revisión documental y advierte que no acredita implementación ni pruebas funcionales. Por ello, sus matrices se utilizan como trazabilidad estática, no como evidencia de ejecución de V1–V5.

### Tareas con implementación o entregable presente

| Tareas | Evidencia | Estado que corresponde informar |
|---|---|---|
| T-001, T-002 | El entorno y la estructura del proyecto están descritos y los archivos correspondientes existen. | Permanecen sin marcar: no se acredita aquí el cumplimiento de todos los criterios de aceptación. |
| T-038 | `app/config.example.php` no contiene credenciales; `app/config.php` está excluido y la plantilla, el D0 y los documentos Markdown no están excluidos por Git. | Completada y marcada en `tasks.md`; la evidencia es la inspección de archivos y reglas de exclusión. |
| T-005 a T-010 y T-039 | `schema.sql` contiene nueve tablas de dominio, tres tablas técnicas auxiliares, claves, restricciones, cinco triggers y `registrar_version_afirmacion`. | Los objetos están presentes en el archivo; las tareas permanecen sin marcar porque esta bitácora no acredita pruebas completas de restricciones, permisos y rollback en la base. |
| T-011, T-014 a T-016 y T-042 | Hay módulos PHP para P1, P2, P3 y P4. V2–V5 incluyen resultados funcionales reportados. | La implementación está presente, pero las tareas permanecen sin marcar porque no se acredita aquí el cumplimiento de todos sus criterios. |
| T-012, T-013 y T-040 | P4 incluye formularios de fuentes y afirmaciones. El conteo estático de `seed.sql` es de 31 llamadas al procedimiento, 15 con fuentes reales y 16 demostrativas; equivalen a 30 afirmaciones lógicas porque una tiene dos versiones. | Entregables presentes; no se importó el seed ni se consultó la base durante esta revisión. Las tareas permanecen sin marcar. |
| T-041 | La tarea requiere verificar directamente en la base los conteos y condiciones del seed. | Pendiente: no se ejecutó una consulta a la base para esta revisión y no se declara completada. |
| T-044 | `README.md` describe la instalación y la configuración local. | Permanece sin marcar: no se verificó en esta revisión una instalación nueva completa siguiendo el README. |
| T-045 | Esta bitácora contiene los cinco bloques y distingue pruebas reportadas, verificaciones estáticas y asuntos pendientes. | Completada y marcada en `tasks.md`. |

### Pruebas del Día 3 y alcance de su evidencia

| Prueba | Evidencia disponible | Clasificación |
|---|---|---|
| V1 — P4 sin fuente | La ejecución del formulario rechazó la afirmación sin fuente y no guardó una afirmación. | Prueba de interfaz reportada como ejecutada en la sesión de P4. |
| V1 — MySQL sin fuente | El `INSERT` directo se ejecutó manualmente en phpMyAdmin. MariaDB lo rechazó con `#1048 - La columna 'fuente_id' no puede ser nula`, por la restricción `NOT NULL` de `afirmaciones.fuente_id`; no se creó la afirmación inválida. El esquema confirma estáticamente esa restricción y la clave foránea. | Prueba de base de datos ejecutada según el resultado y la captura compartidos en la conversación. La captura no está almacenada en el repositorio y la prueba no se reprodujo durante la redacción de esta bitácora. |
| V2 — Título original y traducción | En P3 se abrió `Supply Chain Analyst`; se mostraron el original, el idioma `en` y la traducción en español por separado. | Prueba de navegador reportada como ejecutada; el cargo es DEMO y no acredita un cargo real de Las Bambas. |
| V3 — Sin titular y sin cargo conocido | P2 consultó mediante PDO 10 cargos, 8 personas y 8 vínculos. Se filtró un cargo sin titular y se mostró `DEMO-P007` sin cargo conocido, sin tratarlos como inexistentes. | Consulta de solo lectura y comprobación de interfaz reportadas como ejecutadas. |
| V4 — Corrección versionada | Se corrigió la afirmación DEMO `#19` usando la fuente simulada `#6`; el procedimiento creó `#32` como versión 2. P3 mostró `#19` como Histórico y `#32` como versión actual, con motivo y fuentes. | Prueba funcional reportada como ejecutada sobre un fixture DEMO, no sobre una afirmación real. No se conserva una fecha de ejecución verificable. |
| V5 — Confirmado frente a sugerido | P2 mostró `Confirmado por el cliente` y `Sugerido por PREVERIX` con presentación visual distinta; los registros demostrativos se identificaron como `SIMULADO`. | Prueba de interfaz reportada como ejecutada. |

La tabla distingue las pruebas funcionales ejecutadas y reportadas (incluida la prueba manual de MySQL V1), las revisiones estáticas del esquema y los archivos, y las consultas reportadas que no se reprodujeron durante la redacción. El resultado previo de P2 fue de 31 filas/versiones y 33 asociaciones; tras V4, el estado comunicado fue 32 filas/versiones y 34 asociaciones. Esos conteos son resultados reportados de las consultas de la sesión, no consultas ejecutadas durante la redacción de esta bitácora.

### Pendientes

- T-003 y T-004: configuración y protección de credenciales para integraciones futuras; Gemini no se integró.
- T-017 a T-030: Gemini, extractor, MCP, n8n, auditor, agente estratega, acciones automatizadas y exportación prevista para fases posteriores.
- T-031 a T-037: batería completa de requisitos, invariantes, contratos, integridad, privacidad y validación de alcance.
- T-041: verificación completa de todos los conteos y condiciones del seed después de la corrección #32, con evidencia consolidada.
- T-043: incorporar al paquete de evidencias del repositorio la captura de la prueba directa V1 de MySQL, compartida en la conversación.
- T-046: preparación y publicación del video no acreditadas.

### Descartadas

No se identifica ninguna tarea de `tasks.md` formalmente descartada. Las integraciones y pantallas de fases posteriores están aplazadas por el alcance del Día 3; no se registran como canceladas.

Para esta revisión documental no se ejecutaron sentencias contra la base del proyecto ni se importaron archivos. No se modificaron el D0, `schema.sql` ni `seed.sql`. El historial Git citado corresponde al repositorio consultado; durante esta revisión no se creó un commit ni se hizo push.

## D. ENMIENDAS AL DISEÑO

El contraste entre el diseño actual y su versión de Git anterior al trabajo del Día 3 muestra estos cambios. `docs/D0.pdf` no fue modificado; sus decisiones se conservaron.

| Antes | Cambio documentado | Motivo |
|---|---|---|
| El diseño describía las pantallas funcionales sin separar con suficiente claridad las cuatro pantallas del Día 3 de las capacidades de IA y estrategia futuras. | Se especifican P1 Ficha, P2 Directorio, P3 Detalle con evidencia y P4 Registro/corrección para el Día 3. Extractor, Auditor y Agente estratega quedan en vistas posteriores, sin integración actual. | Alinear el trabajo con el entregable del Día 3 y no presentar como implementadas capacidades futuras. |
| La ficha no explicitaba el país entre los campos que se muestran y validan. | Se agrega `pais` en `expedientes.pais`, obligatorio en P1. | El D0 y el reto exigen mostrar el país y validarlo, sin inferirlo. |
| La relación de cargo real con su fuente, la representación DEMO- y la traducción opcional necesitaban más detalle operativo. | Se documentan identificadores DEMO- y etiquetas para registros simulados, fuente oficial obligatoria para cargos/personas reales y traducción del título del cargo opcional (`NULL`). | Evitar atribuciones sin respaldo y mantener separado título original, idioma y traducción. |
| El versionado describía la transacción sin fijar suficientemente que la escritura se centraliza en MySQL. | Se precisa el procedimiento `registrar_version_afirmacion`, sus permisos, bloqueo de versión activa, creación de asociaciones, actualización histórica limitada y rollback ante error. | Hacer cumplir INV-6 en la base y evitar que la aplicación sobrescriba afirmaciones o sus fuentes. |
| El diseño no separaba explícitamente las obligaciones de semillas del Día 3 de las funcionalidades del producto. | Se añade el mínimo de datos semilla y las condiciones para fuentes oficiales, DEMO, cargos, personas, vínculos, afirmaciones, matriz, expediente y acciones. | Hacer verificable el entregable sin convertir ejemplos simulados en hechos ni afirmar que fuentes aún no verificadas existen. |
| La arquitectura no delimitaba con igual claridad las integraciones futuras y la aplicación local. | Se explicita PDO en el contenedor web y que n8n es externo; Gemini, MCP y n8n representan arquitectura prevista, no integraciones del Día 3. | Respetar el stack y el alcance, sin sugerir conexiones todavía inexistentes. |

Las decisiones originales del D0 se mantienen: oferta de rejillas, plataformas y tuberías FRP/PRFV; relación comercial sin ventas previas; R00 para conocer la organización; R01 para recibir una primera RFQ oficial; profundidad estándar; modo desde cero; y reporte PDF. En el expediente R01 no se declara alcanzado ni se afirma que exista una RFQ.

## E. FUENTES OFICIALES

Las fechas indicadas son las registradas en `database/seed.sql` como `fecha_consulta`; no se infieren fechas de publicación. El seed clasifica cuatro fuentes como **Oficial de la organización**, por lo que se documentan las cuatro y se supera el mínimo de tres. Los datos se describen según el seed y sus afirmaciones asociadas, no como una nueva verificación web realizada para esta bitácora.

| ID en seed | Fuente y URL | Consulta registrada | Dato utilizado en el seed |
|---|---|---|---|
| 1 | Las Bambas, «Conociendo a Las Bambas». [URL](https://www.lasbambas.com/seccion-acerca-de-las-bambas-conociendo-a-las-bambas) | 2026-12-06 | Ubicación en Apurímac, Perú; provincias de Cotabambas y Grau; yacimientos Ferrobamba, Chalcobamba y Sulfobamba. `fecha_dato` queda `NULL`. |
| 2 | Las Bambas, «Proveedores». [URL](https://www.lasbambas.com/proveedores) | 2026-12-06 | Sección de registro de proveedores, instrucciones para entrega de bienes y servicios y código de conducta para proveedores. `fecha_dato` queda `NULL`. |
| 8 | Minera Las Bambas S.A., «Política de Cookies». [URL](https://www.lasbambas.com/politica-de-cookies) | 2026-12-06 | El seed la utiliza para la denominación legal y el RUC; registra 2020-08-20 como fecha de entrada en vigor consignada en el documento (`fecha_dato`), no como fecha de consulta. |
| 9 | Minera Las Bambas S.A. — Gerencia de Desarrollo Social, «Procedimiento para contratación de bienes y servicios locales». [PDF](https://www.lasbambas.com/userfiles/cms/pagina/documento/anexo1-procedimiento-empresarios-proveedores-locales.pdf) | 2026-12-06 | Existencia del procedimiento, etapas de requerimientos y evaluación de propuestas técnicas y económicas, áreas participantes y seguimiento de proveedores. `fecha_dato` queda `NULL`. |

**Clasificación y corroboración.** MMG (#3) se registra como `Pública de terceros`, no como fuente oficial de Minera Las Bambas. MINEM (#4) y SENACE (#10), aunque sean emisores públicos oficiales, también se clasifican como fuentes públicas de terceros respecto de la organización objetivo. La afirmación geográfica de provincias y departamento se asocia a las fuentes #1, #4 y #10: el motivo del seed deja la independencia de MINEM como `No determinada`, y explica la relación entre la publicación corporativa y SENACE. No se presume independencia solo por la diferencia de emisores.
