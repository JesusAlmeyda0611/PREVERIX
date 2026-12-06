# PREVERIX

**Proyecto individual de Inteligencia Artificial**  
**Autor:** Almeyda Chico Jesús  
**Universidad:** Universidad Nacional de Cañete  
**Carrera:** Ingeniería de Sistemas  
**Docente:** Dra. Amanda Durán Carhuamaca

## Descripción

1. PREVERIX es un motor de inteligencia comercial B2B para organizar evidencia sobre un cliente corporativo.
2. El caso académico considera a un proveedor de rejillas, plataformas y tuberías de plástico reforzado con fibra de vidrio (FRP/PRFV).
3. La información se estructura en fuentes, afirmaciones, cargos, personas, vínculos y entidades relacionadas.
4. El diseño distingue la ruta R00, conocer la organización, de R01, conseguir la primera cotización por vía oficial.
5. El PMV propone un proceso trazable y acotado; no garantiza ventas ni presenta inferencias de IA como hechos.

## Caso de estudio

El cliente objetivo del caso es **Minera Las Bambas (Perú)**. El proveedor considerado ofrece productos FRP/PRFV y nunca le ha vendido, según el D0. Este repositorio no añade afirmaciones sobre la organización que carezcan de respaldo documental.

## Objetivo del PMV

Especificar y diseñar un expediente comercial verificable que permita organizar evidencias, identificar vacíos de investigación y orientar acciones para R00 y R01. El alcance se limita a los seis componentes oficiales y a las reglas del reto.

## Componentes oficiales

1. Ficha de expediente.
2. Base de evidencias.
3. Directorio y mapa.
4. Extractor con IA.
5. Auditor.
6. Agente estratega.

## Verbos de PREVERIX

**Descubrir, verificar, auditar, orientar y actuar.**

## Tecnologías seleccionadas

| Tecnología | Uso previsto |
|---|---|
| PHP | Aplicación web y validaciones de dominio. |
| MySQL y XAMPP | Persistencia y entorno local de desarrollo. |
| HTML y CSS | Estructura y presentación de interfaces. |
| JavaScript sin frameworks | Interactividad del navegador. |
| API de Gemini con JSON estructurado | Propuestas asistidas sujetas a validación. |
| Python MCP de solo lectura | Consultas autorizadas sin escrituras. |
| n8n | Orquestación de flujos internos previstos. |
| GitHub | Control de versiones y revisión documental. |
| Mermaid | Diagramas incluidos en Markdown. |

## Documentación del repositorio

### Fuentes y validación

- [D0 del PMV](docs/D0.pdf)
- [Validación documental del Día 2](docs/validacion.md)

Los documentos originales del reto —Documento 1, *Caso y entrega del Día 1*, y Documento 2, *Día 2: Especificar y diseñar*— fueron fuentes de consulta y no se incluyen en el repositorio público.

### Steering

- [Product](.kiro/steering/product.md)
- [Tech](.kiro/steering/tech.md)
- [Structure](.kiro/steering/structure.md)
- [Reglas PREVERIX](.kiro/steering/reglas-preverix.md)

### Especificación del PMV

- [Requisitos](.kiro/specs/preverix-pmv/requirements.md)
- [Diseño](.kiro/specs/preverix-pmv/design.md)
- [Plan de tareas](.kiro/specs/preverix-pmv/tasks.md)

### Decisiones arquitectónicas

- [ADR-001: Validación obligatoria de fuentes](docs/adr/ADR-001-validacion-fuentes.md)
- [ADR-002: Historial de versiones](docs/adr/ADR-002-historial-versiones.md)

## Estructura del repositorio

```text
preverix-almeyda/
├── .gitignore
├── README.md
├── .kiro/
│   ├── steering/
│   │   ├── product.md
│   │   ├── tech.md
│   │   ├── structure.md
│   │   └── reglas-preverix.md
│   └── specs/
│       └── preverix-pmv/
│           ├── requirements.md
│           ├── design.md
│           └── tasks.md
└── docs/
    ├── D0.pdf
    ├── validacion.md
    └── adr/
        ├── ADR-001-validacion-fuentes.md
        └── ADR-002-historial-versiones.md
```

## Estado del proyecto

El repositorio contiene la **especificación y el diseño del Día 2**: requisitos, arquitectura, modelo de datos, contratos, interfaces, tareas futuras y decisiones arquitectónicas. Las tareas continúan pendientes. La aplicación no se ha implementado y las pruebas funcionales todavía no se han ejecutado.