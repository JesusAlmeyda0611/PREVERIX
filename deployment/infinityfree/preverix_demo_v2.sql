SET NAMES utf8mb4;

CREATE TABLE organizaciones (
    organizacion_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identificador_visible VARCHAR(100) NULL,
    es_simulada TINYINT(1) NOT NULL DEFAULT 0,
    razon_social VARCHAR(255) NOT NULL,
    nombre_comercial VARCHAR(255) NULL,
    alias_es VARCHAR(255) NULL,
    alias_en VARCHAR(255) NULL,
    dominio_oficial VARCHAR(255) NULL,
    PRIMARY KEY (organizacion_id),
    UNIQUE KEY uq_organizaciones_identificador_visible (identificador_visible),
    CONSTRAINT chk_organizaciones_es_simulada CHECK (es_simulada IN (0, 1)),
    CONSTRAINT chk_organizaciones_identificador_demo CHECK (
        (es_simulada = 1
            AND identificador_visible IS NOT NULL
            AND BINARY LEFT(identificador_visible, 5) = BINARY 'DEMO-')
        OR
        (es_simulada = 0 AND identificador_visible IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fuentes (
    fuente_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identificador_visible VARCHAR(100) NULL,
    tipo_fuente ENUM(
        'Oficial de la organización',
        'Pública de terceros',
        'Simulada'
    ) NOT NULL,
    clasificacion_evidencia ENUM(
        'Oficial del cliente',
        'Declaración del profesional',
        'Tercero'
    ) NOT NULL DEFAULT 'Tercero',
    es_simulada TINYINT(1) NOT NULL,
    enlace_o_documento TEXT NULL,
    autor VARCHAR(255) NULL,
    seccion VARCHAR(255) NULL,
    origen_fuente VARCHAR(255) NULL,
    fecha_consulta DATE NOT NULL,
    fecha_dato DATE NULL,
    PRIMARY KEY (fuente_id),
    UNIQUE KEY uq_fuentes_identificador_visible (identificador_visible),
    CONSTRAINT chk_fuentes_es_simulada CHECK (es_simulada IN (0, 1)),
    CONSTRAINT chk_fuentes_clasificacion_naturaleza CHECK (
        (tipo_fuente = 'Simulada' AND es_simulada = 1)
        OR
        (tipo_fuente = 'Oficial de la organización'
            AND es_simulada = 0
            AND clasificacion_evidencia = 'Oficial del cliente')
        OR
        (tipo_fuente = 'Pública de terceros'
            AND es_simulada = 0
            AND clasificacion_evidencia IN (
                'Declaración del profesional',
                'Tercero'
            ))
    ),
    CONSTRAINT chk_fuentes_identificador_demo CHECK (
        (tipo_fuente = 'Simulada'
            AND es_simulada = 1
            AND identificador_visible IS NOT NULL
            AND BINARY LEFT(identificador_visible, 5) = BINARY 'DEMO-')
        OR
        (tipo_fuente IN (
                'Oficial de la organización',
                'Pública de terceros'
            )
            AND es_simulada = 0
            AND identificador_visible IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cargos (
    cargo_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identificador_visible VARCHAR(100) NULL,
    es_simulado TINYINT(1) NOT NULL,
    es_vacante TINYINT(1) NOT NULL DEFAULT 0,
    titulo_original VARCHAR(255) NOT NULL,
    idioma_titulo VARCHAR(20) NOT NULL,
    traduccion_titulo VARCHAR(255) NULL,
    familia_funcional VARCHAR(255) NULL,
    nivel VARCHAR(100) NULL,
    fuente_id INT UNSIGNED NULL,
    PRIMARY KEY (cargo_id),
    UNIQUE KEY uq_cargos_identificador_visible (identificador_visible),
    KEY idx_cargos_fuente_id (fuente_id),
    CONSTRAINT fk_cargos_fuentes
        FOREIGN KEY (fuente_id) REFERENCES fuentes (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_cargos_es_simulado CHECK (es_simulado IN (0, 1)),
    CONSTRAINT chk_cargos_es_vacante CHECK (es_vacante IN (0, 1)),
    CONSTRAINT chk_cargos_identificador_demo CHECK (
        (es_simulado = 1
            AND identificador_visible IS NOT NULL
            AND BINARY LEFT(identificador_visible, 5) = BINARY 'DEMO-')
        OR
        (es_simulado = 0 AND identificador_visible IS NULL)
    ),
    CONSTRAINT chk_cargos_fuente_real CHECK (
        es_simulado = 1 OR fuente_id IS NOT NULL
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE personas (
    persona_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identificador_visible VARCHAR(100) NULL,
    nombre VARCHAR(255) NOT NULL,
    es_simulada TINYINT(1) NOT NULL,
    fuente_id INT UNSIGNED NULL,
    PRIMARY KEY (persona_id),
    UNIQUE KEY uq_personas_identificador_visible (identificador_visible),
    KEY idx_personas_fuente_id (fuente_id),
    CONSTRAINT fk_personas_fuentes
        FOREIGN KEY (fuente_id) REFERENCES fuentes (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_personas_es_simulada CHECK (es_simulada IN (0, 1)),
    CONSTRAINT chk_personas_identificador_demo CHECK (
        (es_simulada = 1
            AND identificador_visible IS NOT NULL
            AND BINARY LEFT(identificador_visible, 5) = BINARY 'DEMO-')
        OR
        (es_simulada = 0 AND identificador_visible IS NULL)
    ),
    CONSTRAINT chk_personas_fuente_real CHECK (
        es_simulada = 1 OR fuente_id IS NOT NULL
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expedientes (
    expediente_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id INT UNSIGNED NOT NULL,
    cliente VARCHAR(255) NOT NULL,
    pais VARCHAR(100) NOT NULL,
    oferta TEXT NOT NULL,
    ruta ENUM('R00', 'R01') NOT NULL,
    objetivo TEXT NOT NULL,
    profundidad VARCHAR(100) NOT NULL,
    modo VARCHAR(100) NOT NULL,
    formato_reporte VARCHAR(50) NOT NULL,
    PRIMARY KEY (expediente_id),
    KEY idx_expedientes_organizacion_id (organizacion_id),
    CONSTRAINT fk_expedientes_organizaciones
        FOREIGN KEY (organizacion_id) REFERENCES organizaciones (organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE celdas_matriz (
    celda_matriz_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    familia VARCHAR(255) NOT NULL,
    nivel VARCHAR(100) NOT NULL,
    aplicable TINYINT(1) NOT NULL,
    prioridad ENUM('Alta', 'Media', 'Baja') NOT NULL,
    estado_investigacion VARCHAR(100) NOT NULL,
    PRIMARY KEY (celda_matriz_id),
    UNIQUE KEY uq_celdas_expediente_familia_nivel (expediente_id, familia, nivel),
    CONSTRAINT fk_celdas_expedientes
        FOREIGN KEY (expediente_id) REFERENCES expedientes (expediente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_celdas_aplicable CHECK (aplicable IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE planes_r01 (
    plan_r01_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    plan_json LONGTEXT NOT NULL,
    contexto_json LONGTEXT NOT NULL,
    fecha_aceptacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (plan_r01_id),
    UNIQUE KEY uq_planes_r01_id_expediente (plan_r01_id, expediente_id),
    KEY idx_planes_r01_expediente_fecha (expediente_id, fecha_aceptacion),
    CONSTRAINT fk_planes_r01_expedientes
        FOREIGN KEY (expediente_id) REFERENCES expedientes (expediente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_planes_r01_json CHECK (JSON_VALID(plan_json)),
    CONSTRAINT chk_planes_r01_contexto_json CHECK (JSON_VALID(contexto_json))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vinculos (
    vinculo_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    persona_id INT UNSIGNED NOT NULL,
    organizacion_id INT UNSIGNED NOT NULL,
    cargo_id INT UNSIGNED NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    fuente_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (vinculo_id),
    KEY idx_vinculos_persona_id (persona_id),
    KEY idx_vinculos_organizacion_id (organizacion_id),
    KEY idx_vinculos_cargo_id (cargo_id),
    KEY idx_vinculos_fuente_id (fuente_id),
    CONSTRAINT fk_vinculos_personas
        FOREIGN KEY (persona_id) REFERENCES personas (persona_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculos_organizaciones
        FOREIGN KEY (organizacion_id) REFERENCES organizaciones (organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculos_cargos
        FOREIGN KEY (cargo_id) REFERENCES cargos (cargo_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculos_fuentes
        FOREIGN KEY (fuente_id) REFERENCES fuentes (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_vinculos_fechas CHECK (
        fecha_inicio IS NULL OR fecha_fin IS NULL OR fecha_fin >= fecha_inicio
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmaciones (
    afirmacion_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id INT UNSIGNED NOT NULL,
    expediente_id INT UNSIGNED NULL,
    fuente_id INT UNSIGNED NOT NULL,
    afirmacion_anterior_id INT UNSIGNED NULL,
    cargo_id INT UNSIGNED NULL,
    celda_matriz_id INT UNSIGNED NULL,
    sujeto VARCHAR(255) NOT NULL,
    atributo VARCHAR(255) NOT NULL,
    valor TEXT NOT NULL,
    estado_evidencia ENUM(
        'Confirmado por el cliente',
        'Declarado por el profesional',
        'Corroborado por fuentes independientes',
        'Reportado por tercero',
        'Sugerido por PREVERIX',
        'Pendiente o en conflicto',
        'Validado por el usuario'
    ) NOT NULL,
    estado_vigencia ENUM(
        'Vigente con evidencia',
        'Vigencia pendiente',
        'Histórico'
    ) NOT NULL,
    version INT UNSIGNED NOT NULL,
    fecha_creacion DATETIME NOT NULL,
    motivo_correccion TEXT NULL,
    es_historico TINYINT(1) NOT NULL,
    PRIMARY KEY (afirmacion_id),
    UNIQUE KEY uq_afirmaciones_anterior (afirmacion_anterior_id),
    KEY idx_afirmaciones_organizacion_id (organizacion_id),
    KEY idx_afirmaciones_expediente_id (expediente_id),
    KEY idx_afirmaciones_fuente_id (fuente_id),
    KEY idx_afirmaciones_cargo_id (cargo_id),
    KEY idx_afirmaciones_celda_matriz_id (celda_matriz_id),
    CONSTRAINT fk_afirmaciones_organizaciones
        FOREIGN KEY (organizacion_id) REFERENCES organizaciones (organizacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmaciones_expedientes
        FOREIGN KEY (expediente_id) REFERENCES expedientes (expediente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmaciones_fuentes
        FOREIGN KEY (fuente_id) REFERENCES fuentes (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmaciones_anterior
        FOREIGN KEY (afirmacion_anterior_id) REFERENCES afirmaciones (afirmacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmaciones_cargos
        FOREIGN KEY (cargo_id) REFERENCES cargos (cargo_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmaciones_celdas
        FOREIGN KEY (celda_matriz_id) REFERENCES celdas_matriz (celda_matriz_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_afirmaciones_version CHECK (
        (version = 1
            AND afirmacion_anterior_id IS NULL
            AND motivo_correccion IS NULL)
        OR
        (version > 1
            AND afirmacion_anterior_id IS NOT NULL
            AND motivo_correccion IS NOT NULL
            AND CHAR_LENGTH(TRIM(motivo_correccion)) > 0)
    ),
    CONSTRAINT chk_afirmaciones_historico CHECK (
        (es_historico = 1 AND estado_vigencia = 'Histórico')
        OR
        (es_historico = 0 AND estado_vigencia <> 'Histórico')
    ),
    CONSTRAINT chk_afirmaciones_es_historico CHECK (es_historico IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmacion_fuente (
    afirmacion_id INT UNSIGNED NOT NULL,
    fuente_id INT UNSIGNED NOT NULL,
    resultado_revision_independencia ENUM(
        'Independiente',
        'Dependiente',
        'No determinada',
        'No aplica'
    ) NOT NULL,
    motivo_revision_independencia TEXT NOT NULL,
    PRIMARY KEY (afirmacion_id, fuente_id),
    KEY idx_afirmacion_fuente_fuente_id (fuente_id),
    CONSTRAINT fk_afirmacion_fuente_afirmaciones
        FOREIGN KEY (afirmacion_id) REFERENCES afirmaciones (afirmacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_fuente_fuentes
        FOREIGN KEY (fuente_id) REFERENCES fuentes (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_afirmacion_fuente_motivo CHECK (
        CHAR_LENGTH(TRIM(motivo_revision_independencia)) > 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE acciones (
    accion_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    plan_r01_id INT UNSIGNED NULL,
    descripcion_paso TEXT NOT NULL,
    responsable VARCHAR(255) NULL,
    fecha DATE NULL,
    canal VARCHAR(255) NULL,
    estado ENUM(
        'Pendiente',
        'En gestión',
        'Completado',
        'Bloqueado',
        'No requerido'
    ) NOT NULL,
    PRIMARY KEY (accion_id),
    KEY idx_acciones_expediente_id (expediente_id),
    KEY idx_acciones_plan_r01_expediente (plan_r01_id, expediente_id),
    CONSTRAINT fk_acciones_expedientes
        FOREIGN KEY (expediente_id) REFERENCES expedientes (expediente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_acciones_plan_r01_expediente
        FOREIGN KEY (plan_r01_id, expediente_id)
        REFERENCES planes_r01 (plan_r01_id, expediente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rechazos_afirmacion (
    rechazo_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sujeto VARCHAR(255) NOT NULL,
    atributo VARCHAR(255) NOT NULL,
    valor_intentado TEXT NOT NULL,
    motivo TEXT NOT NULL,
    fecha_rechazo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expediente_id INT UNSIGNED NULL,
    PRIMARY KEY (rechazo_id),
    KEY idx_rechazos_expediente_id (expediente_id),
    CONSTRAINT fk_rechazos_expedientes
        FOREIGN KEY (expediente_id) REFERENCES expedientes (expediente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_rechazos_sujeto CHECK (CHAR_LENGTH(TRIM(sujeto)) > 0),
    CONSTRAINT chk_rechazos_atributo CHECK (CHAR_LENGTH(TRIM(atributo)) > 0),
    CONSTRAINT chk_rechazos_valor CHECK (CHAR_LENGTH(TRIM(valor_intentado)) > 0),
    CONSTRAINT chk_rechazos_motivo CHECK (CHAR_LENGTH(TRIM(motivo)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE historial_decisiones_expediente (
    historial_decision_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    decision VARCHAR(100) NOT NULL,
    valor_anterior TEXT NULL,
    valor_nuevo TEXT NOT NULL,
    fecha_cambio DATETIME NOT NULL,
    PRIMARY KEY (historial_decision_id),
    KEY idx_historial_decisiones_expediente_id (expediente_id),
    CONSTRAINT fk_historial_decisiones_expedientes
        FOREIGN KEY (expediente_id) REFERENCES expedientes (expediente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmacion_extraccion (
    afirmacion_id INT UNSIGNED NOT NULL,
    fuente_id INT UNSIGNED NOT NULL,
    sujeto_tipo ENUM('organizacion', 'cargo', 'persona') NOT NULL,
    texto_literal TEXT NOT NULL,
    idioma VARCHAR(20) NOT NULL,
    traduccion_es TEXT NULL,
    es_inferencia TINYINT(1) NOT NULL,
    es_vacante TINYINT(1) NOT NULL,
    es_simulada TINYINT(1) NOT NULL,
    cargo_id INT UNSIGNED NULL,
    persona_id INT UNSIGNED NULL,
    vinculo_id INT UNSIGNED NULL,
    clave_idempotencia CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fecha_extraccion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (afirmacion_id),
    UNIQUE KEY uq_afirmacion_extraccion_idempotencia (clave_idempotencia),
    KEY idx_afirmacion_extraccion_fuente_id (fuente_id),
    CONSTRAINT fk_afirmacion_extraccion_afirmaciones
        FOREIGN KEY (afirmacion_id) REFERENCES afirmaciones (afirmacion_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_extraccion_fuentes
        FOREIGN KEY (fuente_id) REFERENCES fuentes (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_extraccion_cargos
        FOREIGN KEY (cargo_id) REFERENCES cargos (cargo_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_extraccion_personas
        FOREIGN KEY (persona_id) REFERENCES personas (persona_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_extraccion_vinculos
        FOREIGN KEY (vinculo_id) REFERENCES vinculos (vinculo_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_afirmacion_extraccion_flags CHECK (
        es_inferencia IN (0, 1)
        AND es_vacante IN (0, 1)
        AND es_simulada IN (0, 1)
    ),
    CONSTRAINT chk_afirmacion_extraccion_literal CHECK (
        CHAR_LENGTH(TRIM(texto_literal)) > 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE descartes_extraccion (
    descarte_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fuente_id INT UNSIGNED NOT NULL,
    codigo_vr ENUM('VR-1', 'VR-2', 'VR-3', 'VR-4', 'VR-5', 'VR-6', 'VR-7', 'VR-8') NOT NULL,
    motivo TEXT NOT NULL,
    fecha_descarte DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (descarte_id),
    KEY idx_descartes_extraccion_fuente_id (fuente_id),
    CONSTRAINT fk_descartes_extraccion_fuentes
        FOREIGN KEY (fuente_id) REFERENCES fuentes (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_descartes_extraccion_motivo CHECK (
        CHAR_LENGTH(TRIM(motivo)) > 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO organizaciones (
    organizacion_id, identificador_visible, es_simulada, razon_social,
    nombre_comercial, alias_es, alias_en, dominio_oficial
) VALUES (
    2, 'DEMO-ORG-DIA4', 1, 'Organización demostrativa PREVERIX',
    NULL, NULL, NULL, NULL
);

INSERT INTO fuentes (
    fuente_id, identificador_visible, tipo_fuente, clasificacion_evidencia,
    es_simulada, enlace_o_documento, autor, seccion, origen_fuente,
    fecha_consulta, fecha_dato
) VALUES
(5, 'DEMO-F001', 'Simulada', 'Tercero', 1,
 'Documento demostrativo ficticio: ficha sintética de cargos y escenarios comerciales.',
 'PREVERIX - material de demostración', 'Contenido sintético para pruebas',
 'PREVERIX-DEMO-F001', '2026-12-06', NULL),
(6, 'DEMO-F002', 'Simulada', 'Tercero', 1,
 'Documento demostrativo ficticio: conjunto sintético de personas y vínculos.',
 'PREVERIX - material de demostración', 'Contenido sintético para pruebas',
 'PREVERIX-DEMO-F002', '2026-12-06', NULL),
(7, 'DEMO-F003', 'Simulada', 'Declaración del profesional', 1,
 'Documento demostrativo ficticio: declaraciones y estados para pruebas.',
 'Profesional ficticio de demostración DEMO-DECLARANTE-01',
 'Contenido sintético para pruebas', 'PREVERIX-DEMO-F003', '2026-12-06', NULL);

INSERT INTO expedientes (
    expediente_id, organizacion_id, cliente, pais, oferta, ruta, objetivo,
    profundidad, modo, formato_reporte
) VALUES (
    2, 2, 'PREVERIX - DEMO A2', 'No aplica',
    'Datos DEMO sintéticos; no representan una oferta real.', 'R00',
    'Demostrar el registro controlado de una afirmación simulada y la auditoría de su matriz.',
    'Demostración', 'Desde cero', 'HTML'
);

INSERT INTO celdas_matriz (
    celda_matriz_id, expediente_id, familia, nivel, aplicable, prioridad,
    estado_investigacion
) VALUES
(10, 2, 'Cadena de suministro', 'Gerencia', 1, 'Alta', 'Pendiente'),
(11, 2, 'Cadena de suministro', 'Jefatura / superint.', 1, 'Media', 'Pendiente'),
(12, 2, 'Cadena de suministro', 'Profesional', 1, 'Baja', 'Pendiente'),
(13, 2, 'Compras de bienes', 'Gerencia', 1, 'Media', 'Pendiente'),
(14, 2, 'Compras de bienes', 'Jefatura / superint.', 1, 'Alta', 'Pendiente'),
(15, 2, 'Compras de bienes', 'Profesional', 1, 'Alta', 'Pendiente'),
(16, 2, 'Materiales y almacenes', 'Gerencia', 1, 'Baja', 'Pendiente'),
(17, 2, 'Materiales y almacenes', 'Jefatura / superint.', 1, 'Media', 'Pendiente'),
(18, 2, 'Materiales y almacenes', 'Profesional', 1, 'Media', 'Pendiente');

INSERT INTO cargos (
    cargo_id, identificador_visible, es_simulado, es_vacante, titulo_original,
    idioma_titulo, traduccion_titulo, familia_funcional, nivel, fuente_id
) VALUES
(1, 'DEMO-C001', 1, 0, 'Gerente de cadena de suministro', 'es', NULL, 'Cadena de suministro', 'Gerencia', 5),
(2, 'DEMO-C002', 1, 0, 'Jefe de logística', 'es', NULL, 'Cadena de suministro', 'Jefatura / superint.', 5),
(3, 'DEMO-C003', 1, 0, 'Supply Chain Analyst', 'en', 'Analista de cadena de suministro', 'Cadena de suministro', 'Profesional', 5),
(4, 'DEMO-C004', 1, 0, 'Gerente de compras', 'es', NULL, 'Compras de bienes', 'Gerencia', 5),
(5, 'DEMO-C005', 1, 0, 'Jefe de adquisiciones', 'es', NULL, 'Compras de bienes', 'Jefatura / superint.', 5),
(6, 'DEMO-C006', 1, 0, 'Procurement Specialist', 'en', 'Especialista de adquisiciones', 'Compras de bienes', 'Profesional', 5),
(7, 'DEMO-C007', 1, 0, 'Gerente de materiales', 'es', NULL, 'Materiales y almacenes', 'Gerencia', 5),
(8, 'DEMO-C008', 1, 0, 'Jefe de almacén', 'es', NULL, 'Materiales y almacenes', 'Jefatura / superint.', 5),
(9, 'DEMO-C009', 1, 0, 'Analista de inventarios', 'es', NULL, 'Materiales y almacenes', 'Profesional', 5),
(10, 'DEMO-C010', 1, 0, 'Especialista de contratos', 'es', NULL, 'Compras de bienes', 'Profesional', 5);

INSERT INTO personas (
    persona_id, identificador_visible, nombre, es_simulada, fuente_id
) VALUES
(1, 'DEMO-P001', 'Persona ficticia de demostración 001', 1, 6),
(2, 'DEMO-P002', 'Persona ficticia de demostración 002', 1, 6),
(3, 'DEMO-P003', 'Persona ficticia de demostración 003', 1, 6),
(4, 'DEMO-P004', 'Persona ficticia de demostración 004', 1, 6),
(5, 'DEMO-P005', 'Persona ficticia de demostración 005', 1, 6),
(6, 'DEMO-P006', 'Persona ficticia de demostración 006', 1, 6),
(7, 'DEMO-P007', 'Persona ficticia de demostración 007', 1, 6),
(8, 'DEMO-P008', 'Persona ficticia de demostración 008', 1, 6);

INSERT INTO vinculos (
    vinculo_id, persona_id, organizacion_id, cargo_id, fecha_inicio,
    fecha_fin, fuente_id
) VALUES
(1, 1, 2, 1, NULL, NULL, 6),
(2, 2, 2, 2, NULL, NULL, 6),
(3, 3, 2, 3, NULL, NULL, 6),
(4, 4, 2, 4, NULL, NULL, 6),
(5, 5, 2, 5, NULL, NULL, 6),
(6, 6, 2, 6, NULL, NULL, 6),
(7, 7, 2, NULL, NULL, NULL, 6),
(8, 8, 2, NULL, NULL, NULL, 6);

INSERT INTO afirmaciones (
    afirmacion_id, organizacion_id, expediente_id, fuente_id,
    afirmacion_anterior_id, cargo_id, celda_matriz_id, sujeto, atributo,
    valor, estado_evidencia, estado_vigencia, version, fecha_creacion,
    motivo_correccion, es_historico
) VALUES (
    1, 2, 2, 5, NULL, 1, 10, 'DEMO-C001', 'titulo',
    'Gerente de cadena de suministro', 'Reportado por tercero',
    'Vigente con evidencia', 1, '2026-12-06 00:00:00', NULL, 0
);

INSERT INTO afirmacion_fuente (
    afirmacion_id, fuente_id, resultado_revision_independencia,
    motivo_revision_independencia
) VALUES (
    1, 5, 'No aplica',
    'Fuente de demostración; no se afirma independencia entre fuentes.'
);

INSERT INTO afirmacion_extraccion (
    afirmacion_id, fuente_id, sujeto_tipo, texto_literal, idioma,
    traduccion_es, es_inferencia, es_vacante, es_simulada, cargo_id,
    persona_id, vinculo_id, clave_idempotencia
) VALUES (
    1, 5, 'cargo', 'Gerente de cadena de suministro', 'es', NULL,
    0, 0, 1, 1, NULL, NULL,
    '1111111111111111111111111111111111111111111111111111111111111111'
);

COMMIT;


CREATE TABLE IF NOT EXISTS gemini_usage (
    usage_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usage_date DATE NOT NULL,
    usage_key VARCHAR(64) NOT NULL,
    request_count INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (usage_id),
    UNIQUE KEY uq_gemini_usage_date_key (usage_date, usage_key),
    CONSTRAINT chk_gemini_usage_request_count CHECK (request_count >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
