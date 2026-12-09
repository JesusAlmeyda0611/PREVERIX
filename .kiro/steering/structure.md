# Estructura y convenciones

## Organización de carpetas

```text
preverix-AlmeydaChico/
├─ README.md
├─ .gitignore
├─ database/
│  ├─ schema.sql
│  ├─ seed.sql
│  ├─ migracion_dia4_*.sql
│  ├─ fuentes_dia4.sql
│  ├─ seed_dia5_demo.sql
│  └─ migracion_dia5_*.sql
├─ app/
│  ├─ config.example.php
│  ├─ config.php                 # local, excluido de Git
│  ├─ index.php
│  ├─ config/
│  │  └─ database.php
│  ├─ api/
│  │  ├─ auditoria.php
│  │  └─ informe.php
│  ├─ includes/
│  ├─ modules/
│  │  ├─ expediente.php
│  │  ├─ directorio.php
│  │  ├─ evidencias.php
│  │  ├─ afirmaciones.php
│  │  ├─ extractor.php
│  │  ├─ auditoria.php
│  │  ├─ simulacion_a2.php
│  │  ├─ estratega.php
│  │  └─ reporte_r01.php
│  ├─ services/
│  │  ├─ AuditorVacios.php
│  │  ├─ A2Simulation.php
│  │  ├─ R01PlanValidator.php
│  │  └─ R01PlanPersistence.php
│  └─ assets/
│     ├─ css/app.css
│     ├─ js/app.js
│     └─ img/.gitkeep
├─ tests/
│  ├─ php/
│  └─ python/
├─ .kiro/
│  ├─ steering/
│  │  ├─ product.md
│  │  ├─ tech.md
│  │  ├─ structure.md
│  │  └─ reglas-preverix.md
│  └─ specs/preverix-pmv/
│     ├─ requirements.md
│     ├─ design.md
│     └─ tasks.md
├─ docs/
│  ├─ D0.pdf
│  ├─ validacion.md
│  ├─ bitacora-dia3.md
│  ├─ pruebas-dia4.md
│  ├─ bitacora-dia4.md
│  ├─ pruebas-dia5.md
│  ├─ bitacora-dia5.md
│  ├─ reporte-r01.pdf
│  └─ adr/
├─ prompts/
│  ├─ extractor_v1.md
│  ├─ extractor_v2.md
│  ├─ estratega_v1.md
│  └─ estratega_v1.1.md
├─ mcp/
│  ├─ server.py
│  └─ README.md
└─ .env.example                     # plantilla sin secretos
```

- `.kiro/steering/`: reglas persistentes de producto, tecnología y estructura.
- `.kiro/specs/preverix-pmv/`: requisitos, diseño y tareas del PMV.
- `docs/`: documentación técnica y de validación.
- `database/`: scripts MySQL versionados para estructura y datos semilla.
- `app/`: aplicación PHP; `index.php` enruta P1–P4 a `modules/expediente.php`, `modules/directorio.php`, `modules/evidencias.php` y `modules/afirmaciones.php`. `config/database.php` crea la conexión PDO compartida, `includes/` contiene el marco compartido y `assets/` los recursos estáticos.
- `app/config.example.php`: plantilla versionable sin credenciales reales.
- `app/config.php`: configuración local excluida de Git; obtiene las credenciales de variables de entorno.
- `docs/adr/`: registros de decisiones arquitectónicas.
- `docs/bitacora-dia3.md`: registro del trabajo, prompts, decisiones y fuentes del Día 3.
- `README.md`: descripción general del proyecto.
- `D0.pdf`: documento base corregido del Día 1.
- `validacion.md`: trazabilidad, correcciones a GitHub Copilot y registro de uso de IA.
- `.gitignore`: debe excluir `.env` y otros secretos; el repositorio no contiene claves de API.

La estructura de referencia del Documento 5 nombra `mcp/servidor.py`; el servidor existente se conserva como `mcp/server.py` para no renombrar un archivo funcional. El export local `n8n/flujo_auditoria.json` está excluido de Git; `n8n/flujo_auditoria.github.json` es la copia saneada destinada al repositorio. La copia no demuestra que el workflow activo se haya ejecutado. El reporte exportado `docs/reporte-r01.pdf` sí existe.

P1–P4 y el Extractor, Auditor, mapa y estratega R01 están implementados. El módulo MCP expone cuatro herramientas de solo lectura. El reporte R01 y la validación/persistencia del plan están en sus módulos y servicios PHP. El paquete InfinityFree funcional usa `htdocs-full/`, autenticación, CSRF, datos DEMO y persistencia PHP/PDO transaccional. n8n permanece externo; su ejecución manual fue confirmada por el propietario, pero no se repite aquí.

## Convenciones de nombres de archivos

- Usar nombres descriptivos en minúsculas.
- Separar palabras con guiones medios.
- Conservar nombres existentes sin renombrarlos.
- Usar prefijo `ADR-nnn-` para decisiones arquitectónicas.
- Usar Markdown (`.md`) para especificaciones y documentación.
- Usar nombres de entidad en singular dentro del modelo conceptual.

Ejemplos:

- `organizacion.md`
- `ADR-001-validacion-fuentes.md`
- `ADR-002-historial-versiones.md`
- `validacion.md`

## Convenciones del modelo de datos

Las nueve entidades obligatorias se representan con las siguientes tablas:

| Entidad | Tabla | Clave primaria sugerida | Relación principal |
|---|---|---|---|
| Organización | `organizaciones` | `organizacion_id` | Conserva razón social, nombre comercial, alias oficial y dominio oficial. |
| Cargo | `cargos` | `cargo_id` | Conserva título original, idioma, traducción, familia funcional y nivel. |
| Persona | `personas` | `persona_id` | Se vincula mediante vínculos; no tiene campo textual cargo. |
| Vínculo | `vinculos` | `vinculo_id` | Relaciona persona, organización y cargo opcional con fechas opcionales. |
| Fuente | `fuentes` | `fuente_id` | Guarda enlace o documento, autor, sección y fechas. |
| Afirmación | `afirmaciones` | `afirmacion_id` | Guarda sujeto, atributo, valor, fuente, estados, versión e histórico. |
| Expediente | `expedientes` | `expediente_id` | Conserva cliente, país, oferta, ruta, objetivo y decisiones del D0. |
| Celda de matriz | `celdas_matriz` | `celda_matriz_id` | Registra familia, nivel, aplicabilidad, prioridad y estado de investigación. |
| Acción | `acciones` | `accion_id` | Registra un paso R01 con responsable, fecha, canal y estado. |

Estas tablas no representan componentes funcionales del PMV. Ficha de expediente, base de evidencias, directorio y mapa, extractor con IA, auditor y agente estratega son funcionalidades distintas de las entidades almacenadas.

`afirmacion_fuente` (representada como `AFIRMACION_FUENTE` en el diagrama ER), `rechazos_afirmacion`, `historial_decisiones_expediente`, `afirmacion_extraccion` y `descartes_extraccion` son tablas técnicas auxiliares; no son entidades principales adicionales ni componentes del PMV. Registran asociaciones, trazabilidad, claves de idempotencia, reglas VR aplicadas y cambios del expediente. La clave de idempotencia se guarda en `afirmacion_extraccion`; la ampliación del Día 4 añade además metadatos de vacante a Cargo.

### Nombres de tablas

- Singular conceptual; plural en la tabla.
- Excepción técnica: la tabla de asociación usa el nombre compuesto singular `afirmacion_fuente`, representado en Mermaid como `AFIRMACION_FUENTE`.
- Las tablas auxiliares `rechazos_afirmacion` e `historial_decisiones_expediente` conservan nombres plurales y no añaden entidades principales.
- Solo letras minúsculas y guiones bajos.
- Sin abreviaturas ambiguas.
- Sin prefijos de tecnología.

### Nombres de campos

- Usar `snake_case` en minúsculas.
- Preferir nombres completos y semánticos.
- Usar sufijo de fecha para campos temporales, por ejemplo `fecha_consulta` y `fecha_dato`.
- Evitar nombres genéricos como `dato`, `valor` o `estado` sin contexto.
- Los identificadores serán explícitos y con el nombre de la entidad:

```text
organizacion_id
cargo_id
persona_id
vinculo_id
fuente_id
afirmacion_id
expediente_id
celda_matriz_id
accion_id
```

### Convenciones de identificadores

- Cada tabla usará una clave primaria con sufijo `_id`.
- `*_id` podrá ser una clave numérica o UUID, pero conservará el nombre singular de su entidad.
- Toda clave foránea será la clave primaria de la entidad referenciada y tendrá el sufijo `_id`.
- Toda persona simulada tendrá un identificador visible que comienza exactamente con `DEMO-`.
- Los identificadores DEMO- serán excluyentes de datos personales reales y no deberán tener correo personal ni teléfono personal.
- Los identificadores técnicos no reemplazan los nombres ni los títulos originales.
- Las claves externas deberán apuntar al identificador de la entidad correspondiente y declarar el tipo de relación en el contexto.

### Convenciones por entidad

- **Organización:** deberá registrar razón social, nombre comercial, alias en español e inglés y dominio oficial. Los datos se documentarán con fuentes oficiales y públicas.
- **Cargo:** deberá conservar `titulo_original`, `idioma_titulo`, `traduccion_titulo` (opcional), `familia_funcional` y `nivel`. Puede existir sin titular y referir fuente oficial cuando sea real.
- **Persona:** almacenará datos mínimos permitidos y un identificador. Una persona simulada tendrá identificador con prefijo `DEMO-`. Una persona real solo se registra si la propia organización publica su nombre en una fuente oficial pública, relacionada mediante `fuente_id`. No incluirá un campo textual `cargo`.
- **Vínculo:** relacionará `persona_id`, `organizacion_id` y, opcionalmente, `cargo_id`. `fecha_inicio` y `fecha_fin` serán opcionales.
- **Fuente:** deberá contener `enlace_o_documento`, `autor`, `seccion`, `origen_fuente`, `fecha_consulta` obligatoria y `fecha_dato` opcional.
- **Clasificación de fuente:** `es_simulada` describe si el registro es ficticio; `clasificacion_evidencia` describe si representa una fuente oficial del cliente, una declaración profesional o un tercero. No son equivalentes. Las fuentes simuladas conservan identificador `DEMO-`.
- **Identificación simulada:** Cargo tendrá `es_simulado`; Persona y Fuente tendrán `es_simulada`. Las tres tablas incluirán `identificador_visible`. En registros simulados el identificador comenzará por `DEMO-`; en registros reales el indicador será falso y el identificador DEMO- quedará nulo. Los cargos y personas reales requieren respaldo oficial registrado. La etiqueta visible será `Simulado`; estos metadatos nunca alteran el contenido de una fuente oficial.
- **Afirmación:** deberá contener `sujeto`, `atributo`, `valor`, `fuente_id` obligatorio, estado de evidencia, estado de vigencia, `version`, `fecha_creacion` e indicador de histórico. `motivo_correccion` será obligatorio en cada versión corregida y nulo únicamente en la primera versión. Podrá referenciar `cargo_id`, `celda_matriz_id` y `expediente_id` opcionales.
- **Expediente:** deberá conservar `cliente`, `pais`, `oferta`, `ruta`, `objetivo`, `profundidad`, `modo` y `formato_reporte`. Cliente, país, oferta y objetivo son obligatorios en la ficha. Las tres decisiones de profundidad, modo y formato procederán del D0.
- **Celda de matriz:** deberá identificar `familia`, `nivel`, `aplicable`, `prioridad` y `estado_investigacion`. Familias y niveles representan la matriz de investigación, no cargos confirmados.
- **Acción:** deberá representar el paso del plan R01 mediante `descripcion_paso`, `responsable`, `fecha`, `canal` y `estado`. El estado debe ser uno de: pendiente, en gestión, completado, bloqueado o no requerido.
- **Asociación técnica afirmación-fuente:** la clave primaria compuesta evita duplicar la pareja de identificadores. Debe registrar resultado y motivo de revisión de independencia; la fuente principal de la afirmación también forma parte de sus asociaciones.
- **Registro técnico de rechazos:** conservará fecha y motivo sin almacenar como afirmación el contenido rechazado ni datos personales innecesarios.
- **Afirmación extraída:** `afirmacion_extraccion` conserva el tipo de sujeto, texto literal, idioma, traducción opcional, marcas de inferencia/vacante e identificadores de entidades relacionadas. Una clave SHA-256 única evita guardar de nuevo la combinación normalizada de sujeto, atributo, valor y fuente.
- **Descarte de extracción:** `descartes_extraccion` conserva `fuente_id`, código VR y motivo, sin el JSON completo ni instrucciones sin filtrar.
- **Vacante:** `cargos.es_vacante` identifica una vacante; una vacante no puede tener vínculos asociados.

## Convenciones de versiones

Una corrección se representa como una nueva versión. La versión anterior conserva el contenido, fuente, estado de evidencia y fechas originales; su estado de vigencia pasa a `Histórico` y su indicador histórico cambia a verdadero.

Cada fila de versión conservará:

- identificador de entidad afectada
- número o identificador de versión
- `fecha_creacion` obligatoria, registrada al crear la fila y no modificada después
- `motivo_correccion`, obligatorio y no vacío para cada corrección; nulo solo en la primera versión
- fuente o evidencia que sustenta la nueva versión

La fila nueva registra el motivo que explica su corrección; la versión anterior conserva sus propios valores y fechas. Las tablas versionadas deberán usar una clave primaria de versión independiente o una combinación estable entre entidad, versión y fecha. Una corrección no eliminará ni actualizará en sitio el contenido confirmado de la versión anterior.

## Convenciones documentales

- Redactar toda documentación en español técnico y académico.
- Mantener términos técnicos definidos con la misma denominación en todos los documentos.
- Separar hechos registrados, inferencias y datos simulados.
- Referenciar fuentes y fechas sin atribuir datos no confirmados.