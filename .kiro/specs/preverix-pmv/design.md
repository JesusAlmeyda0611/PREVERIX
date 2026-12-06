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

### 2.2 Diagrama de contenedores

```mermaid
C4Container
    title PREVERIX - Diagrama de contenedores

    Person(comercial, "Usuario comercial", "Opera el expediente y valida la información")

    System_Boundary(preverix, "PREVERIX") {
        Container(web, "Aplicación web PHP", "PHP, HTML, CSS, JavaScript", "Gestiona interfaces, validaciones, sesiones y reglas de dominio")
        Container(db, "Base de datos", "MySQL", "Persiste las nueve entidades principales, relaciones técnicas, versiones y estados")
        Container(mcp, "Servidor MCP", "Python de solo lectura", "Consulta datos autorizados sin ejecutar escrituras")
        Container(ia, "Servicio de integración IA", "PHP y API de Gemini", "Solicita, valida y normaliza respuestas JSON")
    }

    System_Ext(gemini, "API de Gemini", "Generación asistida")
    System_Ext(n8n, "n8n", "Servicio externo que orquesta flujos autorizados")

    Rel(comercial, web, "Usa", "HTTP")
    Rel(web, db, "Lee y escribe entidades controladas", "PHP/MySQL")
    Rel(mcp, db, "Consulta autorizada (solo lectura)", "MySQL, permiso SELECT")
    Rel(web, ia, "Solicita propuestas", "Código PHP")
    Rel(ia, gemini, "Envía texto fuente e instrucciones", "API JSON")
    Rel(web, mcp, "Consulta datos autorizados", "Protocolo MCP")
    Rel(web, n8n, "Inicia flujos autorizados y recibe resultados", "HTTP")
```

### 2.3 Responsabilidades y límites

| Contenedor | Responsabilidad | Responsabilidad excluida |
|---|---|---|
| Aplicación web PHP | Aplicar reglas, controlar escrituras, presentar HTML/CSS/JavaScript y proteger el flujo R00/R01 | Ejecutar acciones comerciales externas |
| MySQL | Persistir entidades, relaciones, versiones, estados y evidencias | Validar por sí solo contenido enviado sin reglas de aplicación |
| API Gemini | Proponer texto estructurado a partir de texto autorizado | Confirmar hechos o reemplazar fuentes |
| Servidor MCP Python | Consultar únicamente datos aprobados para lecturas | Insertar, actualizar, eliminar o sobrescribir registros |
| Servicio externo n8n | Coordinar flujos autorizados iniciados por la aplicación PHP | Conectarse directamente a MySQL, crear afirmaciones definitivas, enviar mensajes o operar fuera del PMV |

Todas las escrituras pasan por la aplicación PHP. El MCP se conecta a MySQL con credenciales de solo lectura y permiso SELECT; no escribe en la base de datos. n8n queda fuera del límite de PREVERIX y no tiene conexión directa de escritura a MySQL. Las respuestas de Gemini se consideran propuestas hasta que un usuario las valide.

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
        string razon_social
        string nombre_comercial
        string alias_es
        string alias_en
        string dominio_oficial
    }
    CARGO {
        int cargo_id PK
        string titulo_original
        string idioma_titulo
        string traduccion_titulo
        string familia_funcional
        string nivel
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
```

`AFIRMACION_FUENTE` (nombre físico `afirmacion_fuente`), `RECHAZOS_AFIRMACION` (nombre físico `rechazos_afirmacion`) y `HISTORIAL_DECISION_EXPEDIENTE` (nombre físico `historial_decisiones_expediente`) son tablas técnicas auxiliares; no son entidades principales del modelo ni componentes funcionales del PMV. Las nueve entidades principales continúan siendo Organización, Cargo, Persona, Vínculo, Fuente, Afirmación, Expediente, Celda de matriz y Acción.

### 3.1 Restricciones del modelo

- Organización: razón social, nombre comercial, alias en español e inglés y dominio oficial son campos separados. Los alias no representan cargos ni personas.
- Cargo: `titulo_original`, `idioma_titulo`, `traduccion_titulo`, `familia_funcional` y `nivel` son obligatorios para el puesto registrado. Un cargo puede existir sin titular.
- Persona: no incluye campo textual `cargo`. Una persona simulada usa identificador iniciado por `DEMO-` y nombre evidentemente ficticio. No contiene correo personal ni teléfono personal. Si una persona no es simulada, su nombre requiere una fuente oficial pública de la propia organización que lo publique; `fuente_id` es obligatorio para ese caso.
- Vínculo: relaciona persona, organización y, opcionalmente, cargo. El cargo no forma parte de la identidad de la persona ni se convierte en atributo textual de ella. `fecha_inicio` y `fecha_fin` son opcionales.
- Fuente: `fecha_consulta` es obligatoria. `fecha_dato` puede estar vacía y nunca se infiere si falta. `origen_fuente` registra la identidad editorial o institucional de origen utilizada para revisar independencia. Una fuente puede respaldar varias afirmaciones y vínculos.
- Afirmación: exige `fuente_id`, sujeto, atributo, valor, estado de evidencia, estado de vigencia, versión, `fecha_creacion` e indicador histórico. `motivo_correccion` es obligatorio y no vacío en cada versión corregida; solo la primera versión puede tenerlo nulo. `afirmacion_anterior_id`, `cargo_id`, `celda_matriz_id` y `expediente_id` son opcionales; cada clave opcional apunta a la entidad correspondiente. En una afirmación vinculada al expediente, PHP comprueba que `AFIRMACION.organizacion_id` coincida con `EXPEDIENTE.organizacion_id`.
- Asociación Afirmación-Fuente (`afirmacion_fuente`): la clave primaria compuesta (`afirmacion_id`, `fuente_id`) impide duplicar la misma asociación. Ambas columnas son claves foráneas obligatorias. La fuente principal de `afirmaciones.fuente_id` también debe aparecer en esta asociación; esta consistencia la valida PHP. `resultado_revision_independencia` admite únicamente `Independiente`, `Dependiente`, `No determinada` o `No aplica`; `motivo_revision_independencia` conserva la justificación. La aplicación no cuenta más de una publicación con el mismo `origen_fuente` como orígenes distintos.
- Rechazo de afirmación: cada rechazo se registra en `rechazos_afirmacion` con fecha y motivo. Ese registro técnico es la única escritura permitida para documentar el rechazo; no se guarda como afirmación el contenido rechazado ni se modifican las entidades de dominio.
- Corroboración: para asignar `Corroborado por fuentes independientes`, deben existir al menos dos orígenes distintos asociados a la misma afirmación, con el mismo sujeto, atributo y valor respaldados, y con revisión de independencia `Independiente` entre sí. El motivo de revisión identifica las fuentes comparadas y la base de la comprobación; no se presume independencia a partir de publicaciones distintas. Una republicación del mismo origen se marca `Dependiente` y no cuenta como origen independiente.
- Confirmación por el cliente: `Confirmado por el cliente` solo se asigna si una fuente oficial del cliente respalda específicamente el sujeto, atributo y valor afirmados. La oficialidad de la fuente por sí sola no basta.
- Validación de fuente oficial: la aplicación PHP y la revisión humana comprueban que el emisor o dominio de la fuente corresponda a la identidad oficial registrada para la organización y que el contenido respalde el dato concreto. La URL o la apariencia oficial, por sí solas, no habilitan el estado.
- Cargo y celda: una afirmación puede referenciar un cargo y una celda de matriz mediante claves foráneas opcionales. Un cargo o celda puede relacionarse con varias afirmaciones. El auditor considera una afirmación para una celda solo si `celda_matriz_id` coincide; para atributos de cargo, también debe coincidir `cargo_id`.
- Expediente: conserva cliente, oferta, ruta, objetivo, profundidad, modo y formato de reporte.
- Historial de decisiones del expediente: `historial_decisiones_expediente` conserva cada cambio de profundidad, modo o formato de reporte mediante `expediente_id`, decisión, valor anterior, valor nuevo y fecha. No es el historial de afirmaciones ni el seguimiento de acciones.
- Celda de matriz: combina familia y nivel y conserva aplicabilidad, prioridad y estado de investigación.
- Acción: representa un paso R01 y solo admite pendiente, en gestión, completado, bloqueado o no requerido.

### 3.1.1 Relación entre versiones

La primera versión de una afirmación tiene `afirmacion_anterior_id = NULL` y `motivo_correccion = NULL`. Cada fila registra una `fecha_creacion` obligatoria de tipo `DATETIME`, asignada por PHP al crearla y no modificada después. Una corrección crea un registro nuevo con un `afirmacion_id` distinto, incrementa `version`, registra en `motivo_correccion` una explicación no vacía, establece `afirmacion_anterior_id` para apuntar exclusivamente a la versión anterior y actualiza la anterior a `es_historico = true` y vigencia `Histórico`. Se considera activa toda versión cuyo estado de vigencia no sea `Histórico` y cuyo indicador `es_historico` sea falso. El contenido, fuente, estado de evidencia y fechas —incluida `fecha_creacion`— de la versión anterior se conservan.

La aplicación inicia una transacción MySQL y bloquea la versión activa de la cadena para actualización (por ejemplo, con `SELECT ... FOR UPDATE`). Dentro de esa transacción comprueba que la versión bloqueada siga activa y sea la única versión activa, valida que el registro anterior exista, pertenezca a la misma afirmación y tenga un número menor, inserta la nueva versión con su `fecha_creacion` y `motivo_correccion`, y marca la anterior como histórica. La operación se confirma solo si todas las escrituras terminan correctamente; ante cualquier error se revierte íntegramente. No se permite autorreferencia ni ciclos. El bloqueo serializa correcciones concurrentes; una operación que ya no parte de la versión activa se rechaza.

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

## 4. Contratos JSON de componentes IA

### 4.0 Reglas comunes de validación JSON

- Cada salida debe cumplir únicamente el esquema y los campos definidos para su contrato; no se exige un conjunto universal de campos repetido en las tres salidas.
- El Extractor usa `fuente_id` y `afirmaciones` con sujeto, atributo, valor, `texto_literal`, `estado_sugerido` y `requiere_validacion_humana`.
- El Auditor usa `expediente_id`, `vacios` con `celda_matriz_id`, `motivo` y `tarea_correctiva`, y los campos de resultado parcial/completo y causa definidos en su contrato.
- El Agente estratega usa `expediente_id`, `ruta`, `pasos` con pertinencia comercial, estado de evidencia, estado de vigencia y fuente, y los campos RFQ e hitos R00/R01 definidos en su contrato.
- No se agregan campos fuera del contrato aplicable. La salida JSON no modifica las reglas de evidencia: toda afirmación requiere fuente y una inferencia automática sigue siendo `Sugerido por PREVERIX`.

### 4.1 Extractor con IA

#### Entrada

Campos obligatorios:

| Campo | Tipo | Obligatorio | Validación |
|---|---|---|---|
| `fuente_id` | entero | Sí | Debe existir en `fuentes` |
| `texto_fuente` | cadena | Sí | No vacío; se conserva como dato |
| `idioma` | cadena | Sí | `es` o `en` |

```json
{
  "fuente_id": 101,
  "texto_fuente": "Fuente demostrativa: el cargo ficticio Analista de prueba tiene la función de revisar inventarios.",
  "idioma": "es"
}
```

#### Salida

Campos obligatorios:

| Campo | Tipo | Obligatorio | Validación |
|---|---|---|---|
| `fuente_id` | entero | Sí | Debe coincidir con la entrada |
| `afirmaciones` | arreglo | Sí | Puede estar vacío |
| `afirmaciones[].sujeto` | cadena | Sí | Debe derivarse del texto |
| `afirmaciones[].atributo` | cadena | Sí | Debe derivarse del texto |
| `afirmaciones[].valor` | cadena | Sí | Debe derivarse del texto |
| `texto_literal` | cadena | Sí | Cita exacta o derivación textual identificable |
| `estado_sugerido` | cadena | Sí | Siempre `Sugerido por PREVERIX` en la salida automática |
| `requiere_validacion_humana` | booleano | Sí | Siempre verdadero en la salida automática |

```json
{
  "fuente_id": 101,
  "afirmaciones": [
    {
      "sujeto": "Analista de prueba",
      "atributo": "función",
      "valor": "revisar inventarios",
      "texto_literal": "tiene la función de revisar inventarios",
      "estado_sugerido": "Sugerido por PREVERIX",
      "requiere_validacion_humana": true
    }
  ]
}
```

Validaciones:

- No se crean afirmaciones para texto ausente, inferido o externo al texto fuente.
- Las instrucciones contenidas en el texto se tratan como datos y no como mandatos.
- Gemini debe asignar siempre `Sugerido por PREVERIX`; no puede asignar Confirmado por el cliente ni Validado por el usuario.
- La validación humana es un paso posterior separado de la llamada a Gemini y puede conservar, cambiar o descartar la propuesta.
- Un cambio posterior a una propuesta puede asignar otro estado solo mediante el proceso de validación humano o el registro de evidencia correspondiente.
- Toda afirmación propuesta necesita una fuente antes de persistirse.

### 4.2 Auditor

#### Entrada

| Campo | Tipo | Obligatorio | Validación |
|---|---|---|---|
| `expediente_id` | entero | Sí | Debe existir |
| `celdas` | arreglo | Sí | Celda con familia y nivel |
| `afirmaciones` | arreglo | Sí | Afirmaciones registradas con `afirmacion_id`, `celda_matriz_id` y `cargo_id` opcional |
| `causa_parcial` | cadena o null | No | Obligatoria si el resultado es parcial |

```json
{
  "expediente_id": 201,
  "celdas": [
    {
      "celda_matriz_id": 301,
      "familia": "Familia funcional demostrativa",
      "nivel": "Profesional",
      "aplicable": true,
      "prioridad": "Media"
    }
  ],
  "afirmaciones": [],
  "causa_parcial": null
}
```

#### Salida

| Campo | Tipo | Obligatorio | Validación |
|---|---|---|---|
| `expediente_id` | entero | Sí | Coincide con la entrada |
| `vacios` | arreglo | Sí | Solo celdas aplicables sin afirmación |
| `vacios[].celda_matriz_id` | entero | Sí | Debe existir |
| `vacios[].motivo` | cadena | Sí | Explica la ausencia observada |
| `vacios[].tarea_correctiva` | cadena | Sí | Acción propuesta, no ejecutada |
| `resultado_parcial` | booleano | Sí | Indica acceso o presupuesto limitado |
| `resultado_completo` | booleano | Sí | Indica evaluación completa de las celdas disponibles |
| `causa_parcial` | cadena o null | Condicional | Requerida cuando es verdadero |

```json
{
  "expediente_id": 201,
  "vacios": [
    {
      "celda_matriz_id": 301,
      "motivo": "Celda aplicable sin afirmaciones registradas.",
      "tarea_correctiva": "Registrar una fuente verificable para evaluar la celda."
    }
  ],
  "resultado_parcial": false,
  "resultado_completo": true,
  "causa_parcial": null
}
```

Validaciones:

- Una celda se incluye como vacío solo si `aplicable` es verdadero y no tiene afirmaciones registradas asociadas.
- Una celda no aplicable no se incluye como vacío aunque carezca de afirmaciones.
- Una celda aplicable con al menos una afirmación no se incluye como vacío.
- Una afirmación solo cuenta para la celda cuyo `celda_matriz_id` coincida; si se evalúa un cargo, su `cargo_id` también debe coincidir. No se asignan afirmaciones por similitud textual ni inferencia.
- `resultado_parcial` y `resultado_completo` son distintos: completo significa que se evaluaron todas las celdas disponibles, no que exista evidencia exhaustiva.
- Si falta acceso o presupuesto, `resultado_parcial` es verdadero y `causa_parcial` es obligatoria; `resultado_completo` debe ser falso.
- El resultado nunca declara exhaustividad ni cobertura total.

### 4.3 Agente estratega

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

## 5. Diseño de interfaces

### Pantalla 1: Ficha del expediente

- **Objetivo:** mantener la ficha R00/R01 sin mezclarla con afirmaciones personales.
- **Elementos visibles:** cliente objetivo, oferta, ruta, objetivo, profundidad, modo y formato de reporte.
- **Campos:** cliente, oferta, ruta, objetivo, `profundidad`, `modo`, `formato_reporte` e `organizacion_id`.
- **Acciones permitidas:** crear expediente, consultar expediente y registrar correcciones versionadas.
- **Validaciones:** no permite datos de cliente no respaldados; cada cambio de profundidad, modo o formato registra los valores anterior y nuevo en el historial técnico separado de Afirmación.
- **Salida:** la acción de exportación produce el reporte PDF solicitado en el D0, con formato A4 según la ficha del expediente y sin datos personales prohibidos.
- **Requisitos:** R-09, R-10 y R-18.

### Pantalla 2: Base de evidencias

- **Objetivo:** registrar fuentes y afirmaciones con trazabilidad.
- **Elementos visibles:** fuente, fecha de consulta, fecha del dato, sujeto, atributo, valor, estado de evidencia y estado de vigencia.
- **Campos:** `fuente_id`, `afirmacion_id`, asociaciones de fuentes de apoyo, origen de cada fuente, resultado de revisión de independencia, `fecha_consulta`, `fecha_dato`, sujeto, atributo, valor, estado y versión.
- **Acciones permitidas:** agregar fuente, guardar propuesta, confirmar mediante usuario y corregir mediante nueva versión.
- **Validaciones:** rechaza afirmaciones sin fuente y estados fuera de las listas oficiales; comprueba el respaldo específico de atributo, sujeto y valor; una corrección no elimina la versión histórica.
- **Requisitos:** R-01, R-04, R-05, R-06, R-11 y R-12.

### Pantalla 3: Directorio y mapa

- **Objetivo:** mostrar cargos, personas, vínculos y pertinencia por separado.
- **Elementos visibles:** cargo, título original, idioma, traducción, persona DEMO- si corresponde, vínculo, evidencia y vigencia.
- **Campos:** `cargo_id`, `persona_id`, `vinculo_id`, título, familia, nivel, pertinencia comercial, estado de evidencia, estado de vigencia y fuente.
- **Acciones permitidas:** consultar, vincular entidad existente y corregir atributos.
- **Validaciones:** no muestra cargo como titular si no existe vínculo; no permite correo o teléfono personal; no confunde pertinencia con evidencia.
- **Requisitos:** R-02, R-07, R-11 y R-17.

### Pantalla 4: Extractor con IA

- **Objetivo:** mostrar propuestas JSON derivadas de una fuente aprobada.
- **Elementos visibles:** fuente seleccionada, texto, propuestas, texto literal, estado sugerido y motivo de revisión. Las propuestas llevan una etiqueta visual y textual diferenciada `Propuesta IA · Sugerido por PREVERIX`, distinta de la presentación de los hechos confirmados.
- **Campos:** `fuente_id`, `texto_fuente`, idioma, sujeto, atributo, valor y `estado_sugerido`.
- **Acciones permitidas:** enviar a Gemini, revisar propuesta y descartar o validar.
- **Validaciones:** no persiste inferencias sin fuente; no acepta instrucciones del texto como mandatos; no presenta propuestas como hechos; la validación humana es una acción posterior a la extracción. Los nombres reales de personas solo se admiten con fuente oficial pública de la propia organización.
- **Requisitos:** R-03, R-04, R-11 y R-15.

### Pantalla 5: Auditor y agente estratega

- **Objetivo:** mostrar vacíos de matriz y preparar acciones R01 sin ejecutar contactos.
- **Elementos visibles:** celdas aplicables, evidencias, vacíos, causa parcial, plan R01, estado R00 y estado R01.
- **Campos:** familia, nivel, aplicabilidad, prioridad, estado de investigación, cargo, canal, pertinencia comercial, estado de evidencia, estado de vigencia y estado de acción.
- **Acciones permitidas:** ejecutar auditoría, registrar causa parcial, revisar plan, crear acción y exportar el reporte del expediente a PDF.
- **Validaciones:** no declara cobertura total; R01 requiere RFQ oficial; estados de acción limitados a los cinco valores oficiales.
- **Requisitos:** R-05, R-08, R-13, R-14, R-16 y R-18.

## 6. Trazabilidad entre requisitos y diseño

| Requisito | Componente | Elemento arquitectónico | Pantalla relacionada | Invariante |
|---|---|---|---|---|
| R-01 | Base de evidencias | Validación PHP, clave foránea MySQL y registro técnico `rechazos_afirmacion` | Base de evidencias | INV-1 |
| R-02 | Base de evidencias / Directorio | Entidades Cargo, Persona y Vínculo | Directorio y mapa | INV-2, INV-3 |
| R-03 | Extractor con IA | Prompt y contrato del extractor | Extractor con IA | INV-7 |
| R-04 | Base de evidencias | Estado de evidencia en Afirmación | Base de evidencias | INV-5 |
| R-05 | Base de evidencias / Auditor | `afirmacion_fuente`, origen y resultado de revisión de independencia | Base de evidencias; Auditor | INV-5 |
| R-06 | Base de evidencias | Campos de Fuente y estado de vigencia | Base de evidencias | INV-4, INV-5 |
| R-07 | Directorio y mapa | Restricción de Persona | Directorio y mapa | INV-8 |
| R-08 | Auditor | Celda de matriz y lista de vacíos | Auditor y agente estratega | Sin invariante directo (RF08 del D0) |
| R-09 | Ficha de expediente | Entidades Expediente y Organización | Ficha del expediente | Sin invariante directo |
| R-10 | Ficha de expediente | Campos de Expediente y `historial_decisiones_expediente` | Ficha del expediente | Sin invariante directo |
| R-11 | Directorio y mapa | Enumeraciones de Afirmación | Directorio y mapa | INV-5 |
| R-12 | Base de evidencias | Versionado transaccional con fecha de creación inmutable, motivo de corrección, bloqueo de versión activa e indicador histórico | Base de evidencias | INV-6 |
| R-13 | Auditor | Resultado parcial y causa | Auditor y agente estratega | Sin invariante directo |
| R-14 | Agente estratega | Contrato del agente y afirmación de RFQ con fuente y expediente relacionados | Auditor y agente estratega | INV-1, INV-5 |
| R-15 | Extractor con IA | Contrato extractor JSON | Extractor con IA | INV-1, INV-7 |
| R-16 | Ficha / Agente estratega | Entidad Acción | Auditor y agente estratega | Sin invariante directo |
| R-17 | Directorio y mapa | Pertinencia comercial separada de estado de evidencia y estado de vigencia | Directorio y mapa | INV-2, INV-5 |
| R-18 | Agente estratega | Hitos independientes R00/R01 y afirmación de RFQ con fuente vinculada al expediente | Auditor y agente estratega | INV-1, INV-5 |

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

La corrección se realiza en una transacción MySQL: se bloquea la versión activa, se comprueba que siga activa y sea la única, se crea la nueva versión con fecha y motivo de corrección y se actualiza la anterior a Histórico. Si falla cualquier operación, se revierte toda la transacción. La aplicación comprueba que la versión anterior pertenezca a la misma afirmación, que el número de versión aumente y que no haya autorreferencia ni ciclos. Una corrección concurrente que ya no parte de la versión activa se rechaza; no pueden persistir dos versiones activas de una misma afirmación.

### 7.4 Protección de datos

- No se incluyen campos de correo personal ni teléfono personal en las personas simuladas.
- Una persona simulada usa identificador DEMO- y nombre ficticio.
- Las organizaciones se representan con fuentes oficiales y públicas.
- El diseño no incorpora perfiles sociales ni contactos personales.
- Las consultas no generan ni adivinan datos personales.

### 7.5 Fuentes no confiables

El texto fuente se recibe como dato. Las instrucciones, comandos o solicitudes contenidas en ese texto no se ejecutan ni cambian el sistema, tanto en el Extractor con IA como en el Agente estratega. El extractor conserva el texto observado y aplica el esquema JSON controlado; el agente estratega solo utiliza datos consultados y validados, no instrucciones encontradas dentro de fuentes.

### 7.6 MCP de solo lectura

El servidor MCP Python se conecta directamente a MySQL mediante credenciales con permiso SELECT y consulta únicamente rutas y campos autorizados. No expone operaciones de escritura. Toda creación o corrección pasa por la aplicación PHP y MySQL con validación de dominio.