-- Registra solo las tres fuentes simuladas oficiales del Día 4.
-- fecha_consulta se fija al ejecutar; fecha_dato respeta el documento fuente.
-- Los identificadores numericos son generados por AUTO_INCREMENT.

SET NAMES utf8mb4;

USE preverix_db;

INSERT INTO fuentes (
    identificador_visible,
    tipo_fuente,
    clasificacion_evidencia,
    es_simulada,
    enlace_o_documento,
    autor,
    seccion,
    origen_fuente,
    fecha_consulta,
    fecha_dato
)
SELECT
    'DEMO-F-A',
    'Simulada',
    'Oficial del cliente',
    1,
    'Documento oficial del reto: docs/Reto-PREVERIX-Dia4.docx',
    NULL,
    'Texto A',
    'Reto PREVERIX Día 4',
    CURRENT_DATE,
    '2026-08-12'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM fuentes WHERE identificador_visible = 'DEMO-F-A'
);

INSERT INTO fuentes (
    identificador_visible,
    tipo_fuente,
    clasificacion_evidencia,
    es_simulada,
    enlace_o_documento,
    autor,
    seccion,
    origen_fuente,
    fecha_consulta,
    fecha_dato
)
SELECT
    'DEMO-F-B',
    'Simulada',
    'Declaración del profesional',
    1,
    'Documento oficial del reto: docs/Reto-PREVERIX-Dia4.docx',
    NULL,
    'Texto B',
    'Reto PREVERIX Día 4',
    CURRENT_DATE,
    NULL
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM fuentes WHERE identificador_visible = 'DEMO-F-B'
);

INSERT INTO fuentes (
    identificador_visible,
    tipo_fuente,
    clasificacion_evidencia,
    es_simulada,
    enlace_o_documento,
    autor,
    seccion,
    origen_fuente,
    fecha_consulta,
    fecha_dato
)
SELECT
    'DEMO-F-C',
    'Simulada',
    'Tercero',
    1,
    'Documento oficial del reto: docs/Reto-PREVERIX-Dia4.docx',
    NULL,
    'Texto C',
    'Reto PREVERIX Día 4',
    CURRENT_DATE,
    '2026-11-03'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM fuentes WHERE identificador_visible = 'DEMO-F-C'
);
