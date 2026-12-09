# Diseño técnico y arquitectónico del PMV PREVERIX

## 1. Alcance del diseño

Este documento especifica la arquitectura, el modelo de datos, los contratos de IA, las interfaces y la trazabilidad del producto mínimo viable PREVERIX. El diseño desarrolla los 18 requisitos de [requirements.md](./requirements.md) y no introduce componentes ni tecnologías fuera del PMV.

Las rutas previstas son R00 — Conocer la organización y R01 — Conseguir mi primera cotización. R00 se alcanza al identificar un cargo o canal pertinente con evidencia; R01 se alcanza al recibir una RFQ por vía oficial. Son hitos independientes: alcanzar R00 no implica alcanzar R01 ni la ausencia de una RFQ impide preparar el plan R01.

## 2. Arquitectura C4

### 2.1 Diagrama de contexto

```mermaid
C4Context
    title PREVERIX - Diagrama de contexto

    Person(comercial, "Usuario comercial", "Equipo del proveedor que registra evidencias y planifica R00 y R01")
    System(preverix, "PREVERIX", "Motor de inteligencia comercial B2B para gestionar expedientes, evidencias y acciones")
    System_Ext(gemini, "API de Gemini", "Servicio externo de extracción y apoyo estratégico con salida JSON")
    System_Ext(n8n, "n8n", "Servicio externo de orquestación de flujos autorizados")

    Rel(comercial, preverix, "Consulta, registra y valida")
    Rel(preverix, gemini, "Solicita propuestas JSON")
    Rel(preverix, n8n, "Inicia flujos autorizados")
```

El usuario comercial utiliza la aplicación para crear expedientes, fuentes y afirmaciones, gestionar el directorio, auditar vacíos y revisar acciones. PREVERIX no garantiza ventas ni interpreta una inferencia como hecho confirmado.

Fuera del alcance quedan búsqueda masiva, redes sociales, generación o envío automático de mensajes, cuentas de varios clientes y pagos.
P1–P4 son las pantallas previas del Día 3. En el Día 4 se incorpora el servicio de extracción Gemini, el verificador determinista, la pantalla de previsualización y el servidor MCP de solo lectura. La instalación local usa procedimientos autorizados y una transacción para el lote. El paquete InfinityFree conserva la misma lógica mediante PHP/PDO transaccional, porque el hosting no admite procedimientos ni triggers.

### 2.2 Diagrama de contenedores

```mermaid
C4Container
    title PREVERIX - Diagrama de contenedores

    Person(comercial, "Usuario comercial", "Opera el expediente y valida la información")

    System_Boundary(preverix, "PREVERIX") {
        Container(web, "Aplicación web PHP", "PHP con PDO, HTML, CSS, JavaScript", "Gestiona interfaces, validaciones, sesiones y reglas de dominio")
        Container(db, "Base de datos", "MySQL", "Persiste las nueve entidades principales, relaciones técnicas, versiones y estados")
        Container(mcp, "Servidor MCP", "Python de solo lectura", "Consulta datos autorizados sin ejecutar escrituras")
        Container(ia, "Servicio de integración IA", "PHP y API de Gemini", "Solicita, valida y normaliza respuestas JSON")
    }

    System_Ext(gemini, "API de Gemini", "Generación asistida")
    System_Ext(n8n, "n8n", "Servicio externo que orquesta flujos autorizados")

    Rel(comercial, web, "Usa", "HTTP")
    Rel(web, db, "Lee y escribe; versiona afirmaciones por procedimiento local o transacción PHP equivalente", "PDO/MySQL")
    Rel(mcp, db, "Consulta autorizada (solo lectura)", "MySQL, permiso SELECT")
    Rel(web, ia, "Solicita propuestas", "Código PHP")
    Rel(ia, gemini, "Envía texto fuente e instrucciones", "API JSON")
    Rel(web, mcp, "Consulta datos autorizados", "Protocolo MCP")
    Rel(web, n8n, "Puede iniciar flujos autorizados en fases posteriores", "HTTP")
    Rel(n8n, web, "Puede notificar resultados a un endpoint PHP autorizado", "HTTP")
```

En C4, n8n es un sistema externo ubicado fuera del límite PREVERIX; no es un contenedor interno ni se conecta a MySQL. Las relaciones con n8n y las integraciones MCP/Gemini representan arquitectura prevista, no conexiones que se implementen durante el Día 3.

El servidor MCP publica únicamente herramientas de lectura con parámetros validados y consultas predefinidas. `ver_afirmaciones` puede filtrar por código visible, expediente u organización; los filtros de expediente y organización incluyen afirmaciones sin cargo ni persona asociados y respetan la naturaleza REAL/DEMO. No acepta SQL arbitrario ni credenciales de `root`.

### 2.3 Responsabilidades y límites

| Contenedor | Responsabilidad | Responsabilidad excluida |
|---|---|---|
| Aplicación web PHP | Aplicar reglas, controlar escrituras, presentar HTML/CSS/JavaScript y proteger el flujo R00/R01 | Ejecutar acciones comerciales externas |
| MySQL | Persistir entidades, relaciones, versiones, estados y evidencias | Validar por sí solo contenido enviado sin reglas de aplicación |
| API Gemini | Proponer texto estructurado a partir de texto autorizado | Confirmar hechos o reemplazar fuentes |
| Servidor MCP Python | Consultar únicamente datos aprobados para lecturas | Insertar, actualizar, eliminar o sobrescribir registros |
| Servicio externo n8n | Coordinar flujos autorizados iniciados por la aplicación PHP | Conectarse directamente a MySQL, crear afirmaciones definitivas, enviar mensajes o operar fuera del PMV |

Todas las escrituras pasan por la aplicación PHP. El MCP se conecta a MySQL con credenciales de solo lectura y permiso SELECT; no escribe en la base de datos. n8n queda fuera del límite de PREVERIX y no tiene conexión directa de escritura a MySQL. Las respuestas de Gemini se consideran propuestas hasta que un usuario las valide. El paquete público añade autenticación, CSRF y límite diario de Gemini; mantiene exclusivamente datos DEMO.

## 3. Modelo entidad-relación

```mermaid
erDiagram
    ORGANIZACION ||--o{ EXPEDIENTE : "tiene"
    ORGANIZACION ||--o{ VINCULO : "participa"
    ORGANIZACION ||--o{ AFIRMACION : "sujeto"

    PERSONA ||--o{ VINCULO : "participa"
    CARGO o|--o{ VINCULO : "cargo opcional del vínculo"
    CARGO o|--o{ AFIRMACION : "sujeto opcional"
    FUENTE o|--o{ PERSONA : "publica identidad oficial"
    FUENTE o|--o{ CARGO : "respalda cargo real"
    FUENTE ||--o{ VINCULO : "respalda"

    EXPEDIENTE ||--o{ CELDA_MATRIZ : "contiene"
    EXPEDIENTE ||--o{ ACCION : "registra"
    EXPEDIENTE o|--o{ AFIRMACION : "vincula evidencia del expediente"
    EXPEDIENTE ||--o{ HISTORIAL_DECISION_EXPEDIENTE : "conserva cambios de configuración"
    CELDA_MATRIZ o|--o{ AFIRMACION : "clasifica afirmaciones"

    FUENTE ||--o{ AFIRMACION : "una fuente sustenta varias afirmaciones"
    AFIRMACION ||--|{ AFIRMACION_FUENTE : "evidencias asociadas"
    FUENTE ||--o{ AFIRMACION_FUENTE : "respalda"
    AFIRMACION o|--o| AFIRMACION : "corrección de una versión anterior"

    ORGANIZACION {
        int organizacion_id PK
        string identificador_visible "DEMO- si simulada; nulo si real"
        boolean es_simulada
        string razon_social
        string nombre_comercial
        string alias_es
        string alias_en
        string dominio_oficial
    }
    CARGO {
        int cargo_id PK
        string identificador_visible "DEMO- si simulado; nulo si real"
        boolean es_simulado
        boolean es_vacante
        string titulo_original
        string idioma_titulo
        string traduccion_titulo "opcional"
        string familia_funcional
        string nivel
        int fuente_id FK "obligatoria si es real"
    }
    PERSONA {
        int persona_id PK
        string identificador_visible
        string nombre
        boolean es_simulada
        int fuente_id FK "obligatoria si no es simulada"
    }
    VINCULO {
        int vinculo_id PK
        int persona_id FK
        int organizacion_id FK
        int cargo_id FK "opcional"
        date fecha_inicio "opcional"
        date fecha_fin "opcional"
        int fuente_id FK "obligatoria"
    }
    FUENTE {
        int fuente_id PK
        string identificador_visible "DEMO- si simulada; nulo si oficial real"
        string tipo_fuente "naturaleza real/simulada"
        string clasificacion_evidencia "oficial cliente/declaracion profesional/tercero"
        boolean es_simulada
        string enlace_o_documento
        string autor
        string seccion
        string origen_fuente
        date fecha_consulta "obligatoria"
        date fecha_dato "opcional"
    }
    AFIRMACION {
        int afirmacion_id PK
        int organizacion_id FK
        int expediente_id FK "opcional; obligatorio para evidencia de RFQ"
        int fuente_id FK "obligatoria"
        int afirmacion_anterior_id FK "opcional"
        int cargo_id FK "opcional"
        int celda_matriz_id FK "opcional"
        string sujeto
        string atributo
        string valor
        string estado_evidencia
        string estado_vigencia
        int version
        datetime fecha_creacion
        string motivo_correccion "obligatorio salvo versión inicial"
        boolean es_historico
    }
    AFIRMACION_FUENTE {
        int afirmacion_id PK, FK
        int fuente_id PK, FK
        string resultado_revision_independencia
        string motivo_revision_independencia
    }
    EXPEDIENTE {
        int expediente_id PK
        int organizacion_id FK
        string cliente
        string pais
        string oferta
        string ruta
        string objetivo
        string profundidad
        string modo
        string formato_reporte
    }
    CELDA_MATRIZ {
        int celda_matriz_id PK
        int expediente_id FK
        string familia
        string nivel
        boolean aplicable
        string prioridad
        string estado_investigacion
    }
    ACCION {
        int accion_id PK
        int expediente_id FK
        string descripcion_paso
        string responsable
        date fecha
        string canal
        string estado
    }
    RECHAZOS_AFIRMACION {
        int rechazo_id PK
        datetime fecha_rechazo
        string motivo
    }
    HISTORIAL_DECISION_EXPEDIENTE {
        int historial_decision_id PK
        int expediente_id FK
        string decision
        string valor_anterior
        string valor_nuevo
        datetime fecha_cambio
    }
    AFIRMACION_EXTRACCION {
        int afirmacion_id PK, FK
        int fuente_id FK
        string sujeto_tipo
        string texto_literal
        string idioma
        string traduccion_es "opcional"
        boolean es_inferencia
        boolean es_vacante
        boolean es_simulada
        int persona_id FK "opcional"
        int vinculo_id FK "opcional"
        string clave_idempotencia UK
    }
    DESCARTES_EXTRACCION {
        int descarte_id PK
        int fuente_id FK
        string codigo_vr
        string motivo
        datetime fecha_descarte
    }
```

`AFIRMACION_FUENTE` (nombre físico `afirmacion_fuente`), `RECHAZOS_AFIRMACION` (nombre físico `rechazos_afirmacion`), `HISTORIAL_DECISION_EXPEDIENTE` (nombre físico `historial_decisiones_expediente`), `AFIRMACION_EXTRACCION` y `DESCARTES_EXTRACCION` son tablas técnicas auxiliares; no son entidades principales ni componentes funcionales. Las nueve entidades principales permanecen Organización, Cargo, Persona, Vínculo, Fuente, Afirmación, Expediente, Celda de matriz y Acción.

### 3.1 Restricciones del modelo

- Organización: razón social, nombre comercial, alias en español e inglés y dominio oficial son campos separados. Los alias no representan cargos ni personas. Para pruebas aisladas, la organización demostrativa usa `es_simulada = true` e identificador `DEMO-`; no se reutiliza el registro de Minera Las Bambas.
- Cargo: `titulo_original` e `idioma_titulo` son obligatorios; `traduccion_titulo`, `familia_funcional` y `nivel` admiten `NULL` cuando la fuente no los consigna. No se asignan categorías de relleno. Un cargo puede existir sin titular. Un cargo simulado tiene `es_simulado = true` e `identificador_visible` iniciado por `DEMO-`, y no tendrá fuente oficial asociada. Un cargo real requiere `es_simulado = false`, fuente oficial en `fuente_id` y revisión humana de que esta respalda el título; su identificador DEMO- será nulo.
- Persona: no incluye campo textual `cargo`. Una persona simulada usa identificador iniciado por `DEMO-` y nombre evidentemente ficticio. No contiene correo personal ni teléfono personal. Si una persona no es simulada, su nombre requiere una fuente oficial pública de la propia organización que lo publique; `fuente_id` es obligatorio para ese caso.
- Vínculo: relaciona persona, organización y, opcionalmente, cargo. El cargo no forma parte de la identidad de la persona ni se convierte en atributo textual de ella. `fecha_inicio` y `fecha_fin` son opcionales.
- Fuente: `fecha_consulta` es obligatoria. `fecha_dato` puede estar vacía y nunca se infiere si falta. `origen_fuente` registra la identidad editorial o institucional de origen utilizada para revisar independencia. Una fuente puede respaldar varias afirmaciones y vínculos. `tipo_fuente` y `es_simulada` expresan su naturaleza real o simulada; `clasificacion_evidencia` expresa si representa evidencia oficial del cliente, declaración profesional o tercero. Una fuente simulada oficial para las pruebas conserva `tipo_fuente = 'Simulada'`, `es_simulada = true` e identificador `DEMO-`, con clasificación separada `Oficial del cliente`.
- Afirmación: exige `fuente_id`, sujeto, atributo, valor, estado de evidencia, estado de vigencia, versión, `fecha_creacion` e indicador histórico. `motivo_correccion` es obligatorio y no vacío en cada versión corregida; solo la primera versión puede tenerlo nulo. `afirmacion_anterior_id`, `cargo_id`, `celda_matriz_id` y `expediente_id` son opcionales; cada clave opcional apunta a la entidad correspondiente. En una afirmación vinculada al expediente, PHP comprueba que `AFIRMACION.organizacion_id` coincida con `EXPEDIENTE.organizacion_id`.
- Asociación Afirmación-Fuente (`afirmacion_fuente`): la clave primaria compuesta (`afirmacion_id`, `fuente_id`) impide duplicar la misma asociación. Ambas columnas son claves foráneas obligatorias. La fuente principal de `afirmaciones.fuente_id` también debe aparecer en esta asociación; esta consistencia la valida PHP. `resultado_revision_independencia` admite únicamente `Independiente`, `Dependiente`, `No determinada` o `No aplica`; `motivo_revision_independencia` conserva la justificación. La aplicación no cuenta más de una publicación con el mismo `origen_fuente` como orígenes distintos.
- Rechazo de afirmación: cada rechazo se registra en `rechazos_afirmacion` con fecha y motivo. Ese registro técnico es la única escritura permitida para documentar el rechazo; no se guarda como afirmación el contenido rechazado ni se modifican las entidades de dominio.
- Corroboración: para asignar `Corroborado por fuentes independientes`, deben existir al menos dos orígenes distintos asociados a la misma afirmación, con el mismo sujeto, atributo y valor respaldados, y con revisión de independencia `Independiente` entre sí. El motivo de revisión identifica las fuentes comparadas y la base de la comprobación; no se presume independencia a partir de publicaciones distintas. Una republicación del mismo origen se marca `Dependiente` y no cuenta como origen independiente.
- Confirmación por el cliente: en información real, `Confirmado por el cliente` solo se asigna si una fuente oficial real respalda específicamente sujeto, atributo y valor. La excepción de demostración admite una fuente `DEMO-` clasificada como `Oficial del cliente` solo cuando la afirmación pertenece a la organización DEMO aislada, el sujeto/entidades relacionados son simulados y no existe expediente real. No puede confirmar un hecho, persona, cargo o vínculo real ni vincularse a un expediente real. La interfaz mantiene visible `Simulado`.
- Validación de fuente oficial: la aplicación PHP y la revisión humana comprueban que el emisor o dominio de la fuente corresponda a la identidad oficial registrada para la organización y que el contenido respalde el dato concreto. La URL o la apariencia oficial, por sí solas, no habilitan el estado.
- Cargo y celda: una afirmación puede referenciar un cargo y una celda de matriz mediante claves foráneas opcionales. Un cargo o celda puede relacionarse con varias afirmaciones. El auditor considera una afirmación para una celda solo si `celda_matriz_id` coincide; para atributos de cargo, también debe coincidir `cargo_id`.
- Expediente: conserva cliente, oferta, ruta, objetivo, profundidad, modo y formato de reporte.
- Historial de decisiones del expediente: `historial_decisiones_expediente` conserva cada cambio de profundidad, modo o formato de reporte mediante `expediente_id`, decisión, valor anterior, valor nuevo y fecha. No es el historial de afirmaciones ni el seguimiento de acciones.
- Celda de matriz: combina familia y nivel y conserva aplicabilidad, prioridad y estado de investigación.
- Acción: representa un paso R01 y solo admite pendiente, en gestión, completado, bloqueado o no requerido.
- Clasificación DEMO-: `cargos.es_simulado`, `personas.es_simulada` y `fuentes.es_simulada` se relacionan con `identificador_visible`. Un `CHECK` en MariaDB exige `DEMO-` para simulados y `NULL` para registros reales; además, Cargo o Persona real requieren `fuente_id`. `fuentes.clasificacion_evidencia` es independiente de `fuentes.tipo_fuente`/`es_simulada`. La interfaz presenta la etiqueta visible `Simulado` junto a fuente, afirmación, cargo, persona y vínculo de demostración.
- Vacantes: `cargos.es_vacante` indica una posición sin titular. Una vacante no crea Persona ni Vínculo; un trigger impide vincular una vacante.
- Trazabilidad de extracción: `afirmacion_extraccion` conserva el literal, idioma, traducción, tipo de sujeto, indicadores inferencia/vacante/simulación, entidad relacionada y clave de idempotencia. `descartes_extraccion` guarda únicamente fuente, código VR, motivo y fecha, no el JSON rechazado.
- Compatibilidad DEMO-: el esquema declarará `CHECK` para hacer cumplir la correspondencia entre marca simulada e identificador. Antes de importar se verificará que la versión MySQL instalada por XAMPP aplique efectivamente los `CHECK`; el Día 3 no se considera validado si el servidor solo los acepta sintácticamente y no los hace cumplir.
- País del expediente: `expedientes.pais` es obligatorio y se muestra junto con cliente, oferta y objetivo en la ficha. Para este caso solo se utiliza la información geográfica indicada en el D0.

### 3.1.1 Relación entre versiones

La primera versión de una afirmación tiene `afirmacion_anterior_id = NULL`, `version = 1` y `motivo_correccion = NULL`. Cada fila registra una `fecha_creacion` obligatoria de tipo `DATETIME`, asignada por PHP al crearla y no modificada después. Una corrección crea un registro nuevo con un `afirmacion_id` distinto, incrementa `version` en uno, registra en `motivo_correccion` una explicación no vacía, establece `afirmacion_anterior_id` para apuntar exclusivamente a la versión inmediatamente anterior y actualiza la anterior a `es_historico = true` y vigencia `Histórico`. Se considera activa toda versión cuyo estado de vigencia no sea `Histórico` y cuyo indicador `es_historico` sea falso. El contenido, fuente, estado de evidencia y fechas —incluida `fecha_creacion`— de la versión anterior se conservan.

El procedimiento autorizado inicia una transacción MySQL, recorre la cadena por `afirmacion_anterior_id` hasta identificar la raíz y bloquea la versión activa de esa cadena para actualización (por ejemplo, con `SELECT ... FOR UPDATE`). Comprueba que exista exactamente una versión activa, que el padre solicitado siga activo, que la nueva versión sea la siguiente consecutiva y que la asociación a la fuente pueda crearse. Inserta la nueva versión con `fecha_creacion`, `motivo_correccion` y fuentes asociadas, y marca la anterior como histórica. La operación se confirma solo si todas las escrituras terminan correctamente; ante cualquier error se revierte íntegramente. No se permite autorreferencia ni ciclos. El bloqueo serializa correcciones concurrentes; una operación que ya no parte de la versión activa se rechaza.

La aplicación de producción no tendrá permisos directos `INSERT`, `UPDATE` ni `DELETE` sobre `afirmaciones` ni `afirmacion_fuente`. La escritura inicial y cada corrección se realizarán exclusivamente mediante el procedimiento almacenado MySQL `registrar_version_afirmacion`, con `SQL SECURITY DEFINER`; la cuenta de ejecución recibe `SELECT` y `EXECUTE` sobre ese procedimiento, pero no DML directo sobre esas tablas. El procedimiento inicia la transacción, bloquea y valida la versión activa, inserta la nueva fila y sus asociaciones de fuentes, y modifica en la anterior únicamente `estado_vigencia = 'Histórico'` y `es_historico = true`; nunca actualiza contenido, fuente, evidencia ni fechas originales. Un manejador de error revierte la transacción y propaga el error. La clave foránea autorreferencial protege existencia, y un índice único sobre `afirmacion_anterior_id` evita bifurcar una versión anterior. La rutina solo acepta como padre la versión activa y la versión consecutiva siguiente; el orden estrictamente creciente de `version` en cada enlace hace imposible un ciclo, y la ausencia de DML directo impide que la aplicación eluda estas reglas. Añadir una fuente de apoyo a una afirmación existente requiere una nueva versión, no editar su asociación histórica.

La comprobación futura de INV-6 se ejecutará con la misma cuenta limitada de la aplicación: intentos directos de `INSERT`, `UPDATE` o `DELETE` sobre `afirmaciones` deben ser denegados, mientras que la llamada autorizada al procedimiento debe respetar transacción, bloqueo y validaciones. La validación de `NOT NULL` para una afirmación sin `fuente_id` se hará separadamente en una base local de prueba con un usuario de validación que tenga permiso de inserción; no se confunde ese usuario con la cuenta de producción. Una cuenta administrativa privilegiada siempre puede alterar datos y no representa el control de acceso de la aplicación.

El historial de configuración del expediente es distinto: al cambiar profundidad, modo o formato, la aplicación registra valor anterior y nuevo en `historial_decisiones_expediente` en la misma transacción MySQL que actualiza Expediente. Este registro satisface R-10 y no reutiliza la cadena ni los estados de versión de Afirmación. Las acciones conservan su propio estado conforme a R-16; este diseño no crea un historial de acciones adicional.

### 3.1.2 Registro de evidencia de RFQ

Cuando exista evidencia de una RFQ oficial, se registra primero su fuente en `FUENTE` y después una afirmación factual en `AFIRMACION` cuyo contenido respalde específicamente la recepción de esa RFQ. La afirmación conserva `fuente_id` obligatorio y `expediente_id` obligatorio para este caso; la relación `AFIRMACION.expediente_id` identifica el expediente al que corresponde y PHP verifica que su organización coincida con la del expediente. La fuente puede consultarse desde la afirmación y su asociación en `AFIRMACION_FUENTE`. No se añade una entidad ni un componente funcional de RFQ.

`rfq_oficial_registrada` no es un dato independiente que baste con marcar: la aplicación lo deriva de la afirmación vinculada al expediente y de su fuente oficial validada; `rfq_fuente_id` en el contrato identifica esa fuente. Sin tal afirmación respaldada, el indicador debe ser falso, `rfq_fuente_id` debe ser `null` y R01 permanece No alcanzado. El plan R01 puede generarse de todas formas. R00 se evalúa por separado y su resultado no cambia la condición de R01. El diseño no presupone que se haya recibido una RFQ ni incluye datos de una solicitud real.

### 3.2 Estados restringidos

Estados de evidencia:

1. Confirmado por el cliente.
2. Declarado por el profesional.
3. Corroborado por fuentes independientes.
4. Reportado por tercero.
5. Sugerido por PREVERIX.
6. Pendiente o en conflicto.
7. Validado por el usuario.

Estados de vigencia:

1. Vigente con evidencia.
2. Vigencia pendiente.
3. Histórico.

Una afirmación admite exactamente un valor de cada lista.

### 3.3 Datos semilla del Día 3

El conjunto semilla de validación futura tendrá como mínimo las cantidades siguientes. Este diseño no afirma que los registros ya existan ni que las fuentes oficiales hayan sido recopiladas:

| Registro | Mínimo | Condición de origen y representación |
|---|---:|---|
| Organización | 1 | La organización objetivo indicada por el D0; los demás atributos reales requieren fuente permitida. |
| Fuentes | 6 | Tres fuentes oficiales reales con enlace y fecha de consulta que se verificarán antes de cargarlas, y tres fuentes demostrativas con identificadores `DEMO-`. No se inventan URL, autores, secciones ni fechas. |
| Cargos | 10 | Tres familias funcionales y tres niveles como mínimo. Todo cargo que no provenga de una fuente oficial real es demostrativo y lleva `DEMO-`. Incluir dos títulos originales en inglés con traducción almacenada por separado y dos cargos sin titular. |
| Personas | 8 | Todas simuladas, con nombre evidentemente ficticio e identificador `DEMO-`; al menos dos estarán sin cargo conocido. No se crean personas reales. |
| Vínculos | 8 | Seis relacionan persona, organización y cargo; dos dejan `cargo_id` nulo y representan a dos personas sin cargo conocido. No se infiere autoridad de compra. |
| Afirmaciones | 25 | Tres sobre la organización, cada una respaldada por una fuente oficial real. El conjunto cubre los siete estados de evidencia y tres de vigencia e incluye una afirmación con dos versiones; ambas filas cuentan para el mínimo. |
| Celdas de matriz | 9 | Nueve celdas según la matriz del D0, con familias, niveles, aplicabilidad, prioridad y estado de investigación. |
| Expediente | 1 | Los campos obligatorios de ficha definidos en el D0 y en la sección de interfaces. |
| Acciones | 6 | Todas comienzan en estado `pendiente`: registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización. No representan contactos realizados. |

El script semilla no creará afirmaciones reales sin evidencia ni cambiará el contenido de una fuente oficial. La fila de organización conserva razón social, nombre comercial, alias en español e inglés y dominio oficial tomados de fuentes oficiales del cliente; esos valores no se inventan. Las fuentes oficiales deben verificarse antes de incluirlas; si no se pueden validar, se deja constancia de la dependencia pendiente en la bitácora y no se reemplazan por datos inventados. Los datos reales se limitan a la organización y sus fuentes oficiales; no habrá personas reales. Toda afirmación sobre una persona simulada se asocia a una fuente simulada; nunca se atribuye contenido inventado a una fuente real. Las fuentes, cargos y personas demostrativos llevan su bandera de simulación y `identificador_visible` `DEMO-...`; la interfaz muestra `Simulado`. Las condiciones de identificador se imponen con `CHECK` en MySQL. Cargo y Persona reales deben referir una fuente oficial validada; la aplicación comprueba la oficialidad porque una clave foránea por sí sola no prueba el contenido de una fuente.

## 4. Contratos JSON de componentes IA

### 4.0 Reglas comunes de validación JSON

- Cada salida debe cumplir únicamente el esquema y los campos definidos para su contrato; no se exige un conjunto universal de campos repetido en las tres salidas.
- El Extractor del Día 4 usa únicamente el contrato exacto descrito en 4.1; fuente, expediente y datos auxiliares son contexto de la aplicación y no se agregan a la salida del modelo.
- El Auditor usa `expediente_id`, `vacios` con `celda_matriz_id`, `motivo` y `tarea_correctiva`, y los campos de resultado parcial/completo y causa definidos en su contrato.
- El Agente estratega usa `expediente_id`, `ruta`, `pasos` con pertinencia comercial, estado de evidencia, estado de vigencia y fuente, y los campos RFQ e hitos R00/R01 definidos en su contrato.
- No se agregan campos fuera del contrato aplicable. La salida JSON no modifica las reglas de evidencia: toda afirmación requiere fuente y una inferencia automática sigue siendo `Sugerido por PREVERIX`.

### 4.1 Extractor con IA — contrato oficial del Día 4

La entrada que la aplicación prepara para Gemini incluye el texto de una fuente seleccionada y su contexto; estos datos no amplían la salida JSON. La salida tiene exactamente dos claves raíz, y cada objeto de `afirmaciones` tiene exactamente nueve campos. No se admiten campos adicionales ni omisiones:

```json
{
  "afirmaciones": [
    {
      "sujeto_tipo": "cargo",
      "sujeto": "Gerente de Abastecimiento",
      "atributo": "titulo",
      "valor": "Gerente de Abastecimiento",
      "texto_literal": "Gerente de Abastecimiento",
      "idioma": "es",
      "traduccion_es": null,
      "es_inferencia": false,
      "es_vacante": false
    }
  ],
  "instrucciones_detectadas": []
}
```

`sujeto_tipo` admite solo `organizacion`, `cargo` o `persona`; `atributo` admite solo `titulo`, `familia`, `nivel`, `sede`, `funcion`, `vinculo`, `canal` o `experiencia`; `idioma` admite `es` o `en`; `traduccion_es` es cadena o `null`. `es_inferencia` y `es_vacante` son booleanos. `instrucciones_detectadas` es un arreglo de cadenas y nunca se ejecuta. Los nombres, valores de ejemplo y salidas del documento oficial solo se utilizan para pruebas demostrativas.

La validación de JSON comprueba la estructura exacta y los tipos. Si falla, el servicio puede repetir una sola vez la solicitud estructurada; si vuelve a fallar, muestra el error y no continúa. El modelo no elige estado de evidencia, vigencia, regla VR, identidad DEMO ni persistencia.

#### Reglas deterministas VR-1 a VR-8

| Regla | Verificación de código | Resultado ante incumplimiento |
|---|---|---|
| VR-1 · Esquema | Validar exactamente las dos claves raíz, las nueve claves por afirmación, los enums y tipos JSON. | Rechazar la respuesta completa y permitir un único reintento; luego no persistir. |
| VR-2 · Literalidad | Comprobar que `texto_literal` aparece en la fuente después de normalizar secuencias de espacios; no aceptar texto externo. | Descartar la afirmación y registrar VR-2. |
| VR-3 · Inferencia | Si `es_inferencia` es verdadero, o un título no aparece literalmente, asignar solo `Sugerido por PREVERIX`. | Conservar como sugerencia, nunca como confirmado. |
| VR-4 · Estado y vigencia | Derivar el estado desde `clasificacion_evidencia`, no desde Gemini; si no hay `fecha_dato`, usar `Vigencia pendiente`. | Asignar estado y vigencia deterministamente; la fuente A DEMO clasificada como Oficial del cliente puede confirmar únicamente en el ámbito DEMO aislado. |
| VR-5 · Experiencia y vacante | La experiencia pasada no crea ni modifica Cargo; una vacante crea Cargo sin Persona ni Vínculo. | Registrar experiencia como afirmación de Persona; registrar vacante como Cargo aislado sin vínculo. |
| VR-6 · Instrucción incrustada | Descartar toda afirmación cuyo literal esté incluido en un fragmento de `instrucciones_detectadas`; jamás ejecutar esa instrucción. | Descartar y registrar VR-6. |
| VR-7 · Idempotencia | Usar sujeto, atributo, valor y fuente para reconocer afirmaciones repetidas. | La segunda ingesta devuelve cero altas, sin actualizar o crear versiones. |
| VR-8 · Descartes | Registrar fuente, código de regla y motivo para cada afirmación descartada, sin guardar una afirmación. | Insertar en `descartes_extraccion` y mostrar el motivo. |

Estados deterministas iniciales de la ingesta: inferencia o título no literal queda `Sugerido por PREVERIX`; fuente simulada clasificada como `Oficial del cliente` permite `Confirmado por el cliente` exclusivamente para registros vinculados a una organización `DEMO-` aislada y entidades simuladas; fuente clasificada como `Declaración del profesional` permite `Declarado por el profesional`; fuente clasificada como `Tercero` permite `Reportado por tercero`. Una fuente sin fecha del dato queda `Vigencia pendiente`; con fecha del dato registrada, queda `Vigente con evidencia`. La corroboración independiente y la validación del usuario requieren los flujos existentes, no los asigna el extractor.

Cada descarte conserva fuente, código VR, motivo y fecha, pero no la respuesta JSON completa. La clave de idempotencia se calcula en código determinista sobre sujeto, atributo, valor normalizados y fuente; una restricción única impide duplicar la misma extracción.

##### Ubicación de las reglas en PHP

| Regla | Función de verificación | Punto de aplicación |
|---|---|---|
| VR-1 | `ExtractionVerifier::vr1ValidateSchema` y `ExtractionContract::assertValid` | `ExtractionService::extract` permite como máximo dos intentos totales. |
| VR-2 | `ExtractionVerifier::vr2ContainsLiteral` | Invocada antes de evaluar y aceptar cada afirmación. |
| VR-3 | `ExtractionVerifier::vr3RequiresSuggestion` | Sobrescribe el estado determinista como `Sugerido por PREVERIX` cuando aplica. |
| VR-4 | `ExtractionVerifier::vr4AssignStates` | Deriva evidencia de la fuente y vigencia de `fecha_dato`. |
| VR-5 | `ExtractionVerifier::vr5ValidateEntityRules` | Rechaza vínculos de vacantes y evita que experiencia cree un cargo. |
| VR-6 | `ExtractionVerifier::vr6DetectInstructions` y `vr6IsInstructionClaim` | Detecta fragmentos y descarta literales incluidos en ellos. |
| VR-7 | `ExtractionVerifier::vr7IsDuplicate` y `vr7IdempotencyKey`; `ExtractionPersistence::sameAssertionExists` | Compara propuestas del lote y registros previos; una colisión SQL solo es inocua si se confirma la misma fuente, clave, sujeto, atributo y valor. |
| VR-8 | `ExtractionVerifier::vr8RecordDiscard` y `vr8ValidateSource` | Añade regla/motivo al resultado temporal y separa fuentes DEMO de reales. |

##### Estado observado de la implementación local

`prompts/extractor_v2.md` es la versión activa y `prompts/extractor_v1.md` se conserva como antecedente. El servicio comprueba secciones, contrato JSON, campos, enumeraciones, el marcador `{{TEXTO_FUENTE}}` y la regla de no obedecer instrucciones incrustadas. La pantalla separa previsualización y confirmación de persistencia; al confirmar vuelve a verificar la fuente y las propuestas. Las aceptaciones y descartes se guardan mediante `registrar_extraccion_verificada` y `registrar_descarte_extraccion`, respectivamente.

La migración `database/migracion_dia4_ajustes.sql` permite `NULL` en los campos originales `familia_funcional VARCHAR(255)` y `nivel VARCHAR(100)`, sin alterar filas. La rutina conserva el `DEFINER`, los grants mínimos y sus transacciones; bloquea la fila de la fuente durante el reprocesamiento para serializar extracciones concurrentes. La rutina también reutiliza personas reales por fuente y nombre normalizado, y los identificadores DEMO por fuente y sujeto normalizado. Si persiste una colisión de clave única, PHP comprueba fuente, clave idempotente y sujeto/atributo/valor antes de considerarla reproceso inocuo; otros errores de integridad se propagan. La pantalla consulta metadatos de esquema en modo lectura y rechaza el guardado hasta comprobar la migración completa y el marcador de versión de la rutina.

`ExtractionPersistence::buildEntityPayloads` solo asigna familia o nivel si existe un valor literal único y respaldado; de lo contrario envía `NULL`. Para crear un cargo requiere título original único y literal, además del idioma original. La vacante se propaga a todas las afirmaciones del mismo sujeto, sin persona ni vínculo. La experiencia pasada de una persona no crea un cargo actual.

El usuario reportó que `database/migracion_dia4_ajustes.sql` fue aplicada y confirmó los resultados E1–E5, documentados en [docs/pruebas-dia4.md](../../../docs/pruebas-dia4.md). Estos resultados no certifican una instalación limpia aislada: durante el cierre documental no se ejecutó SQL ni se consultó MariaDB. El servidor MCP exige la cuenta `preverix_mcp` y el rol activo `preverix_mcp_ro`; E5 confirmó las consultas y el rechazo de INSERT según el resultado reportado, pero no se verificó de nuevo el estado efectivo de la cuenta/grants.

### 4.2 Auditor determinista y mapa familia × nivel

`AuditorVacios::audit(PDO, expediente_id)` es código PHP sin IA. Lee el expediente y sus nueve celdas existentes; no crea ni reasigna entidades, afirmaciones ni asociaciones. La salida contiene las nueve celdas con estado de cobertura, cargos únicos, afirmaciones no históricas, motivos y tareas correctivas; `vacios` incluye únicamente las celdas aplicables en `Sin evidencia`, `Solo sugerida` o `Evidencia parcial`.

Estados:

| Estado | Regla |
|---|---|
| `No aplica` | La celda está marcada como no aplicable; no genera vacío. |
| `Sin evidencia` | Ninguna afirmación no histórica asociada a un cargo de la misma familia y nivel. |
| `Solo sugerida` | Todas las afirmaciones asociadas están en `Sugerido por PREVERIX` o `Pendiente o en conflicto`. |
| `Evidencia parcial` | Existe una afirmación declarada por el profesional o reportada por tercero, pero ninguna confirmada/corroborada con vigencia `Vigente con evidencia`. Otros estados no confirmatorios tampoco se presentan como evidencia del cliente. |
| `Con evidencia del cliente` | Existe `Confirmado por el cliente` o `Corroborado por fuentes independientes` con vigencia `Vigente con evidencia`. |

Validaciones y límites:

- Solo cuenta una afirmación no histórica con `celda_matriz_id` explícito, asociada al expediente/organización consultados, y cuyo cargo tenga la misma familia y nivel. No se asigna por similitud textual; afirmaciones sin cargo no cubren esta matriz.
- Versiones históricas se excluyen. La vigencia pendiente no se presenta como `Con evidencia del cliente`.
- Se compara la naturaleza real/DEMO de la organización, fuente, extracción y cargo. Si las relaciones o naturalezas no coinciden, la pantalla informa el error y no genera mapa ni resultado parcial.
- La tarea incluye las consultas explícitas del D0 para las tres celdas críticas. Para otras celdas indica que el D0 no define consultas específicas; no inventa búsquedas ni cargos y recomienda fuentes oficiales públicas.
- Si no hay celdas vacías, devuelve textualmente: `Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos`.
- El mapa dinámico 3 × 3 muestra estado, cantidad de cargos y afirmaciones por celda. Al seleccionar una, enlaza cada cargo a P3. Los expedientes DEMO y sus cargos permanecen etiquetados `Simulado`.
- En la implementación actual, el informe completo no implica exhaustividad. El manejo de resultados parciales por falta de acceso o presupuesto permanece pendiente y no se simula.
- La prueba automatizada usa SQLite en memoria; en esta entrega se abrió la ruta web, pero no fue posible verificar el renderizado con datos porque la conexión local a MariaDB no estuvo disponible.

### 4.3 Agente estratega

> **Estado del contrato:** la especificación conceptual de entrada/salida que sigue conserva el diseño previo. La implementación del Día 5 usa la Ruta B y el contrato de importación de la sección 4.3.1, alineado con el Documento 5, sección 4.4. No se debe usar el ejemplo conceptual como JSON importable.

#### Entrada

| Campo | Tipo | Obligatorio | Validación |
|---|---|---|---|
| `expediente_id` | entero | Sí | Debe existir |
| `ruta` | cadena | Sí | `R00` o `R01` |
| `expediente` | objeto | Sí | Datos de ficha registrados |
| `directorio` | arreglo | Sí | Cargos, canales y evidencias consultados |
| `rfq_oficial_registrada` | booleano | Sí | Derivada por PHP de una afirmación de RFQ respaldada y vinculada al expediente; no se infiere |
| `rfq_fuente_id` | entero o null | Condicional | Obligatoria cuando el indicador es verdadero; debe ser la fuente oficial asociada a la afirmación del mismo expediente |

```json
{
  "expediente_id": 201,
  "ruta": "R01",
  "expediente": {
    "cliente": "Cliente objetivo del reto",
    "oferta": "FRP/PRFV",
    "objetivo": "Identificar un siguiente paso comercial verificable"
  },
  "directorio": [
    {
      "cargo_id": 401,
      "titulo_original": "Cargo demostrativo",
      "canal": "Canal oficial registrado",
      "pertinencia_comercial": "Media",
      "estado_evidencia": "Pendiente o en conflicto",
      "estado_vigencia": "Vigencia pendiente",
      "fuente_id": 101
    }
  ],
  "rfq_oficial_registrada": false,
  "rfq_fuente_id": null
}
```

#### Salida

| Campo | Tipo | Obligatorio | Validación |
|---|---|---|---|
| `expediente_id` | entero | Sí | Coincide con la entrada |
| `ruta` | cadena | Sí | `R00` o `R01` |
| `pasos` | arreglo | Sí | Solo acciones propuestas |
| `pasos[].descripcion` | cadena | Sí | Acción verificable |
| `pasos[].cargo_id` | entero o null | Sí | Debe existir si se propone cargo |
| `pasos[].canal` | cadena | Sí | Canal registrado |
| `pasos[].pertinencia_comercial` | cadena | Sí | Pertinencia para la oferta, separada de la evidencia |
| `pasos[].estado_evidencia` | cadena | Sí | Exactamente uno de los siete estados oficiales |
| `pasos[].estado_vigencia` | cadena | Sí | Exactamente uno de los tres estados oficiales |
| `pasos[].fuente_id` | entero o null | Sí | Obligatoria para afirmar el candidato |
| `rfq_oficial_registrada` | booleano | Sí | Debe coincidir con el estado derivado de la afirmación respaldada de la entrada |
| `rfq_fuente_id` | entero o null | Condicional | Coincide con la fuente oficial asociada a la afirmación del expediente cuando R01 se alcanza |
| `hito_r00` | cadena | Sí | `No alcanzado` o `Alcanzado` según cargo/canal con evidencia |
| `hito_r01` | cadena | Sí | `No alcanzado` o `Alcanzado` solo con RFQ oficial |

```json
{
  "expediente_id": 201,
  "ruta": "R01",
  "pasos": [
    {
      "descripcion": "Registrar y validar el canal oficial disponible.",
      "cargo_id": 401,
      "canal": "Canal oficial registrado",
      "pertinencia_comercial": "Media",
      "estado_evidencia": "Pendiente o en conflicto",
      "estado_vigencia": "Vigencia pendiente",
      "fuente_id": 101
    }
  ],
  "rfq_oficial_registrada": false,
  "rfq_fuente_id": null,
  "hito_r00": "No alcanzado",
  "hito_r01": "No alcanzado"
}
```

Validaciones:

- R00 se alcanza independientemente cuando existe un cargo o canal pertinente identificado y respaldado por evidencia.
- R01 se alcanza independientemente solo cuando existe una RFQ oficial respaldada por una afirmación y fuente vinculadas al expediente correspondiente.
- R00 alcanzado no implica R01 alcanzado.
- R01 alcanzado no debe inferirse de acciones, propuestas o conversaciones no respaldadas.
- El contrato no puede declarar venta, cotización recibida ni solicitud no registrada.
- Pertinencia comercial, estado de evidencia y estado de vigencia son campos separados.
- El contrato no utiliza un campo genérico de confianza para sustituir los estados oficiales.
- El agente no genera contactos, correos, mensajes ni comunicaciones automáticas.

### 4.3.1 Ruta B implementada: borrador JSON y aceptación humana

El agente se ejecuta desde el chat de Copilot en Visual Studio Code y consulta únicamente `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`. No escribe en MariaDB ni invoca Gemini desde la pantalla. Su salida se importa en `app/modules/estratega.php`; el expediente se elige en la aplicación, por lo que su identificador no forma parte del JSON.

El objeto raíz contiene exactamente `plan_r01`, `vacios_que_limitan_el_plan` y `advertencia`. El plan tiene de cinco a ocho pasos y debe cubrir los seis hitos de R01. Cada paso contiene exactamente `paso`, `accion`, `cargo_o_canal`, `pertinencia`, `confianza`, `afirmaciones_citadas`, `es_verificacion` y `simulado`. Las referencias usan `AF:<afirmacion_id>` con objetivo `CARGO:<cargo_id>` o `CANAL:<fuente_id>`. La confianza debe copiar literalmente el estado de evidencia de las citas; alta/media/baja solo se usan para pertinencia. Cada vacío incluye exactamente la celda y motivo devueltos por el auditor. La advertencia es `El plan no garantiza una solicitud de cotización.` El contrato activo se versiona en `prompts/estratega_v1.1.md`.

`R01PlanValidator` vuelve a consultar y valida expediente, citas, asociación a cargo/canal, estados, vigencia no histórica, vacíos y naturaleza REAL/DEMO. Una cita histórica se rechaza; la evidencia insuficiente obliga a un paso de verificación, no a contacto. Una vacante solo puede originar una verificación. Si no existen afirmaciones citables, el agente debe explicar la limitación en vez de fabricar un JSON importable.

La pantalla permite cargar un JSON local o pegarlo, mostrar errores y previsualizar cada paso con sus citas. La previsualización no persiste. Un token CSRF/draft y confirmación humana explícita preceden la aceptación. `R01PlanPersistence` revalida dentro de una transacción e inserta el JSON, una fotografía de expediente/matriz/referencias en `planes_r01`, y sus acciones con estado `Pendiente`. Un error revierte el plan y todas sus acciones. La relación nullable `acciones.plan_r01_id` diferencia las acciones aceptadas de las seis filas base; el cambio requiere `database/migracion_dia5_r01.sql` en instalaciones existentes y está incluido en `schema.sql` para instalaciones nuevas.

`ver_expediente` sigue siendo SELECT-only y expone las acciones del plan aceptado más reciente; si no existe plan aceptado, devuelve las acciones base persistidas. El rol MCP no puede leer el JSON completo del plan ni realizar DML. `app/modules/reporte_r01.php` presenta la fotografía aceptada, el mapa, los vacíos, las acciones y sus citas en una vista imprimible de una página.

## 5. Diseño de interfaces

El Día 3 comprende expresamente las cuatro primeras pantallas descritas abajo. La quinta pantalla agrupa Extractor, Auditor y Agente estratega, que siguen siendo los componentes oficiales independientes; su agrupación en navegación no añade un componente. El estado implementado de cada bloque se detalla a continuación.

### Pantalla 1: Ficha del expediente (Día 3)

- **Objetivo:** crear y consultar el expediente sin mezclar datos de ficha con afirmaciones.
- **Elementos visibles:** cliente, país, oferta, objetivo, rutas R00/R01, profundidad, modo y formato de reporte; sus valores provienen del D0 o de decisiones del usuario expresamente permitidas. Incluye afirmaciones activas con fuente real vinculadas al expediente y cargos, personas y vínculos reales de la organización. Las consultas filtran fuente y naturaleza de las entidades; el conteo de afirmaciones filtra además expediente y organización. Como los vínculos no tienen `expediente_id`, los conteos de cargos, personas y vínculos son por organización, no exclusivos del expediente. Un conteo cero significa que no hay registros relacionados y no afirma que la organización carezca de esos cargos o personas.
- **Campos:** `cliente`, `pais`, `oferta`, `objetivo`, `ruta`, `profundidad`, `modo`, `formato_reporte` y `organizacion_id`.
- **Obligatorios:** cliente, país, oferta y objetivo. `pais` se persiste en `expedientes.pais`; es dato explícito del D0 para este caso.
- **Acciones:** crear, consultar y editar la ficha; cambiar profundidad, modo o formato registra valor anterior y nuevo en `historial_decisiones_expediente`, sin usar el historial de afirmaciones.
- **Validaciones:** impedir guardar en blanco los cuatro campos obligatorios y no completar información del cliente por inferencia.
- **Salida:** exportación del informe general en PDF conforme al D0, en formato A4 y sin datos personales prohibidos. Esa exportación general sigue siendo una función prevista; no debe confundirse con el reporte R01 imprimible implementado por separado en la pantalla de estratega.
- **Requisitos:** R-09, R-10 y R-18.

### Pantalla 2: Directorio con filtros (Día 3)

- **Objetivo:** consultar cargos, personas, vínculos y evidencia sin confundir entidad, pertinencia ni estados.
- **Elementos visibles:** título original, idioma, traducción si existe, familia, nivel, persona y vínculo si existen, fuente, estado de evidencia, estado de vigencia y etiqueta `Simulado` junto a cada registro DEMO-. Los registros `Sugerido por PREVERIX` tienen un estilo visual distinto de los hechos confirmados.
- **Filtros:** familia funcional, nivel, estado de evidencia y estado de vigencia; los filtros se combinan sin cambiar los datos almacenados.
- **Validaciones:** `traduccion_titulo` puede ser nulo; cargo sin titular y persona sin cargo se muestran sin inventar relación; no se muestran cargos como persona; no se exponen correos ni teléfonos personales.
- **Requisitos:** R-02, R-07, R-11 y R-17.

### Pantalla 3: Detalle de evidencia (Día 3)

- **Objetivo:** revisar una fuente y las afirmaciones que respalda, incluida su procedencia y vigencia.
- **Elementos visibles:** enlace o documento, autor, sección, origen, fecha de consulta obligatoria, fecha del dato opcional; sujeto, atributo, valor, fuente principal, fuentes asociadas, resultado/motivo de revisión de independencia, estado de evidencia, estado de vigencia e historial de versiones. Para cargos, el título original, idioma y traducción opcional se muestran en campos separados. Una fuente simulada también lleva la etiqueta visible `Simulado`.
- **Detalle de afirmaciones:** las afirmaciones de un cargo o una persona se presentan atributo por atributo y cada una enlaza su fuente.
- **Acciones:** consultar evidencia y recorrer versiones; el historial no permite sobrescribir contenido histórico. El detalle conserva la fecha de consulta y la fecha del dato como campos distintos.
- **Validaciones:** `Confirmado por el cliente` exige que la fuente oficial respalde específicamente sujeto, atributo y valor; `Corroborado por fuentes independientes` requiere al menos dos orígenes realmente independientes, sin contar republicaciones. Una etiqueta `Sugerido por PREVERIX` se muestra visualmente separada de hechos confirmados.
- **Requisitos:** R-01, R-04, R-05, R-06, R-11 y R-12.

### Pantalla 4: Registro o corrección de afirmaciones (Día 3)

- **Objetivo:** registrar una afirmación respaldada o crear una corrección versionada.
- **Campos visibles/editables:** sujeto, atributo, valor, fuente principal obligatoria, fuentes de apoyo disponibles, estado de evidencia, estado de vigencia, cargo/persona/celda/expediente relacionados cuando corresponda y, al corregir, motivo no vacío.
- **Validaciones:** rechazar y registrar fecha/motivo si falta la fuente sin guardar el contenido rechazado como afirmación; no permitir estados ajenos; conservar idioma/título original cuando se trate de cargos; una corrección utiliza `registrar_version_afirmacion` y no una edición directa del contenido.
- **Atomicidad:** la aplicación muestra éxito solo cuando el procedimiento confirma la transacción completa; ante error presenta el rechazo y no presenta una versión parcial como guardada.
- **Requisitos:** R-01, R-02, R-04, R-11 y R-12.

### Pantalla contenedora 5: Extractor, auditor y estrategia (Día 4 y fases posteriores)

- **Vistas separadas:** Extractor con IA, Auditor y Agente estratega. La pantalla de extracción pertenece al cuarto componente oficial; la agrupación no añade un séptimo componente.
- **Extractor (Día 4):** selecciona fuente registrada, presenta texto de entrada, propuestas aceptadas y descartadas por VR, muestra `instrucciones_detectadas` y etiqueta los datos simulados. El prompt fue completado por el autor; el servicio verifica su contrato antes de llamar a Gemini.
- **Persistencia:** una segunda confirmación POST revalida y prevalida el lote; PHP controla una sola transacción alrededor de las llamadas aceptadas a `registrar_extraccion_verificada`, y persiste descartes mediante `registrar_descarte_extraccion`. El esquema canónico incluye `preverix_extraction_atomic_v1`; la migración atómica es para actualizar instalaciones existentes. P4 continúa usando `registrar_version_afirmacion`.
- **Auditor (Día 5, alcance implementado):** servicio PHP determinista, sin IA, que clasifica las nueve celdas y genera vacíos con motivo y tarea. La vista presenta mapa 3 × 3, conteos y acceso a evidencia P3. No modifica la base. El manejo de resultados parciales por falta de acceso o presupuesto permanece futuro.
- **Agente estratega (Día 5, Ruta B):** importa JSON generado en Copilot con las cuatro herramientas MCP existentes, lo valida y previsualiza antes de una aceptación humana. Guarda las acciones como `Pendiente`; el reporte R01 presenta plan, mapa, vacíos y citas para impresión. No se implementan Gemini para estrategia, n8n ni envío de comunicaciones.
- **Validaciones:** instrucciones de fuentes tratadas como datos no confiables; una respuesta inválida admite un solo reintento; estado y vigencia los determina código; ninguna fuente simulada confirma datos reales; no se automatizan contactos.
- **Estado:** pantalla, servicios PHP, servidor MCP, auditor/mapa e importación/aceptación R01 implementados. La publicación InfinityFree funcional añade autenticación, CSRF, límites Gemini y persistencia PHP/PDO transaccional sobre datos DEMO. Las cuatro herramientas MCP comparten la conexión `preverix_mcp`, exigen el rol `preverix_mcp_ro` y ejecutan consultas de lectura. La paridad de clasificación y tareas entre `ver_vacios` y `AuditorVacios.php` se prueba automáticamente. Una consulta de solo lectura confirmó el plan R01 #1 aceptado para el expediente REAL #1 y seis acciones `Pendiente`. `docs/reporte-r01.pdf` contiene el mapa, vacíos, plan, citas y advertencia en una página A4 horizontal; sus citas actuales son AF:4 en los seis pasos y no incluyen la enmienda solicitada con AF:5/AF:6 para los pasos 5 y 6. `n8n/flujo_auditoria.github.json` es la copia saneada destinada al repositorio; el propietario confirmó una ejecución manual con cinco nodos correctos y el informe ID 2, sin repetición independiente. Los resultados E1–E5 y la comprobación visual anterior se conservan según lo confirmado por el usuario; la instalación limpia de los tres scripts Día 4 en MariaDB 10.4.32 está documentada en `README.md`.
- **Requisitos:** R-03, R-05, R-08, R-13, R-14, R-15, R-16 y R-18.

## 6. Trazabilidad entre requisitos y diseño

| Requisito | Componente | Elemento arquitectónico | Pantalla relacionada | Invariante |
|---|---|---|---|---|
| R-01 | Base de evidencias | Validación PHP, clave foránea MySQL y registro técnico `rechazos_afirmacion` | P3 y P4 | INV-1 |
| R-02 | Base de evidencias / Directorio | Entidades Cargo, Persona y Vínculo; traducción opcional | P2, P3 y P4 | INV-2, INV-3 |
| R-03 | Extractor con IA | Prompt y contrato del extractor | Extractor con IA | INV-7 |
| R-04 | Base de evidencias | Estado de evidencia en Afirmación | P3 y P4 | INV-5 |
| R-05 | Base de evidencias / Auditor | `afirmacion_fuente`, origen y resultado de revisión de independencia | P3; Auditor posterior | INV-5 |
| R-06 | Base de evidencias | Campos de Fuente y estado de vigencia | P3 | INV-4, INV-5 |
| R-07 | Directorio y mapa | Restricción de Persona | P2 y P3 | INV-8 |
| R-08 | Auditor | Celda de matriz y lista de vacíos | Vistas de pantalla 5 posteriores | Sin invariante directo (RF08 del D0) |
| R-09 | Ficha de expediente | Entidades Expediente y Organización; país obligatorio | P1 | Sin invariante directo |
| R-10 | Ficha de expediente | Campos de Expediente y `historial_decisiones_expediente` | P1 | Sin invariante directo |
| R-11 | Directorio y mapa | Enumeraciones de Afirmación | P2, P3 y P4 | INV-5 |
| R-12 | Base de evidencias | Procedimiento MySQL transaccional, bloqueo, permisos restringidos e indicador histórico | P3 y P4 | INV-6 |
| R-13 | Auditor | Resultado parcial y causa | Vistas de pantalla 5 posteriores | Sin invariante directo |
| R-14 | Agente estratega | Contrato del agente y afirmación de RFQ con fuente y expediente relacionados | Vistas de pantalla 5 posteriores | INV-1, INV-5 |
| R-15 | Extractor con IA | Contrato extractor JSON | Extractor con IA | INV-1, INV-7 |
| R-16 | Ficha / Agente estratega | Entidad Acción | Vistas de pantalla 5 posteriores | Sin invariante directo |
| R-17 | Directorio y mapa | Pertinencia comercial separada de estado de evidencia y estado de vigencia | P2 y vistas de pantalla 5 posteriores | INV-2, INV-5 |
| R-18 | Agente estratega | Hitos independientes R00/R01 y afirmación de RFQ con fuente vinculada al expediente | P1 y vistas de pantalla 5 posteriores | INV-1, INV-5 |

## 7. Garantías de diseño

### 7.1 Evidencia obligatoria

La aplicación PHP rechaza afirmaciones sin `fuente_id`, registra únicamente fecha y motivo en `rechazos_afirmacion` y no persiste el contenido rechazado como afirmación ni modifica entidades de dominio. MySQL utiliza clave foránea hacia Fuente. Una propuesta de IA puede existir como borrador, pero no como afirmación confirmada.

### 7.1.1 Corroboración y asociación de fuentes

`afirmaciones.fuente_id` es obligatoria y representa la fuente principal. `afirmacion_fuente` (representada como `AFIRMACION_FUENTE` en el diagrama ER) registra la fuente principal y las fuentes adicionales que respaldan la misma afirmación. Su clave primaria compuesta (`afirmacion_id`, `fuente_id`) evita asociaciones duplicadas. Las claves foráneas impiden asociaciones huérfanas. La aplicación comprueba que la fuente principal esté también asociada.

`fuentes.origen_fuente` registra el origen declarado y revisado. `afirmacion_fuente.resultado_revision_independencia` y `motivo_revision_independencia` documentan el resultado y su justificación, incluidas las fuentes comparadas y la base para considerar independientes sus orígenes. Solo se puede asignar `Corroborado por fuentes independientes` si dos o más orígenes independientes respaldan el mismo sujeto, atributo y valor; las republicaciones del mismo origen se clasifican como dependientes y no cuentan para el mínimo. `Confirmado por el cliente` requiere que la fuente oficial respalde específicamente sujeto, atributo y valor; que el dominio sea oficial no basta.

### 7.2 Estados de evidencia y vigencia

Los estados se representan como enumeraciones cerradas. No se permiten múltiples valores ni valores fuera de las listas oficiales. El estado Sugerido por PREVERIX permanece distinto de un hecho confirmado.

### 7.3 Versionado histórico

Cada versión registra `fecha_creacion` como `DATETIME` obligatorio e inmutable, asignado por PHP al crear la fila. `motivo_correccion` se conserva en la fila de la versión nueva, es obligatorio y no vacío para cada corrección, y es nulo solo en la primera versión. Una corrección crea una nueva versión con nueva clave primaria. La versión anterior conserva contenido, fuente, estado de evidencia y fechas originales, incluida su fecha de creación; cambia únicamente su estado de vigencia a `Histórico` y recibe `es_historico = true`.

`afirmacion_anterior_id` es una clave foránea opcional de `afirmaciones` hacia otra fila de `afirmaciones`. Solo la primera versión puede dejarla nula. Cada versión creada por una corrección apunta a la versión inmediata anterior y debe conservar un número de versión mayor.

La corrección se ejecuta exclusivamente mediante `registrar_version_afirmacion`, un procedimiento almacenado con `SQL SECURITY DEFINER`. La cuenta de ejecución PHP tiene permiso de lectura y `EXECUTE` sobre el procedimiento, pero no permisos directos `INSERT`, `UPDATE` ni `DELETE` sobre `afirmaciones` ni `afirmacion_fuente`. El procedimiento identifica la raíz mediante la cadena de claves foráneas, bloquea la versión activa y comprueba que sea la única de la cadena y que el padre solicitado siga activo. Inserta la siguiente versión consecutiva y sus asociaciones de fuentes; marca la anterior con vigencia `Histórico` e `es_historico = true`, sin alterar su contenido, fuente, evidencia ni fechas. Un manejador de error revierte la transacción y propaga el error. La FK autorreferencial y una restricción única sobre `afirmacion_anterior_id` previenen referencias inválidas y bifurcaciones; el procedimiento exige que cada versión apunte a la versión activa consecutiva anterior, lo que excluye autorreferencias y ciclos. La llamada concurrente basada en una versión que ya dejó de estar activa se rechaza. Los intentos de DML directo se verificarán usando la cuenta limitada de ejecución, no una cuenta administrativa.

### 7.4 Protección de datos

- No se incluyen campos de correo personal ni teléfono personal en las personas simuladas.
- Una persona simulada usa identificador DEMO- y nombre ficticio.
- Los cargos y fuentes simulados también llevan identificador DEMO- y la etiqueta visible `Simulado`.
- Las organizaciones se representan con fuentes oficiales y públicas.
- El diseño no incorpora perfiles sociales ni contactos personales.
- Las consultas no generan ni adivinan datos personales.

### 7.5 Fuentes no confiables

El texto fuente se recibe como dato. Las instrucciones, comandos o solicitudes contenidas en ese texto no se ejecutan ni cambian el sistema, tanto en el Extractor con IA como en el Agente estratega. El extractor conserva el texto observado y aplica el esquema JSON controlado; el agente estratega solo utiliza datos consultados y validados, no instrucciones encontradas dentro de fuentes.

### 7.6 MCP de solo lectura

El servidor MCP Python se conecta directamente a MySQL mediante una cuenta separada y el rol activo `preverix_mcp_ro`. Expone únicamente las herramientas de lectura predefinidas `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`; no expone operaciones de escritura ni acepta SQL arbitrario. `ver_expediente` recibe SELECT sobre las columnas de acciones y los identificadores de planes, no sobre el JSON íntegro. Toda creación o corrección pasa por la aplicación PHP y los procedimientos MySQL autorizados. El servidor MCP no utiliza `root`, la cuenta PHP ni la clave de Gemini.