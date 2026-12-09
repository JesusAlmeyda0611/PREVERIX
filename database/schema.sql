CREATE DATABASE IF NOT EXISTS preverix_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE preverix_db;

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

-- Definer dedicado, bloqueado para conexiones; el importador requiere privilegios
-- administrativos para crear la cuenta, conceder privilegios y fijar el DEFINER.
CREATE USER IF NOT EXISTS 'preverix_version_definer'@'localhost' ACCOUNT LOCK;
ALTER USER 'preverix_version_definer'@'localhost' ACCOUNT LOCK;

GRANT SELECT, INSERT
    ON preverix_db.afirmaciones
    TO 'preverix_version_definer'@'localhost';
GRANT UPDATE (estado_vigencia, es_historico)
    ON preverix_db.afirmaciones
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT, INSERT
    ON preverix_db.afirmacion_fuente
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT
    ON preverix_db.fuentes
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT
    ON preverix_db.organizaciones
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT
    ON preverix_db.expedientes
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT
    ON preverix_db.celdas_matriz
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT
    ON preverix_db.cargos
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT
    ON preverix_db.personas
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT
    ON preverix_db.vinculos
    TO 'preverix_version_definer'@'localhost';
GRANT TRIGGER
    ON preverix_db.fuentes
    TO 'preverix_version_definer'@'localhost';
GRANT TRIGGER
    ON preverix_db.cargos
    TO 'preverix_version_definer'@'localhost';
GRANT TRIGGER
    ON preverix_db.personas
    TO 'preverix_version_definer'@'localhost';
GRANT TRIGGER
    ON preverix_db.vinculos
    TO 'preverix_version_definer'@'localhost';

DELIMITER //

CREATE DEFINER = 'preverix_version_definer'@'localhost'
TRIGGER trg_fuentes_clasificacion_bi
BEFORE INSERT ON fuentes
FOR EACH ROW
BEGIN
    IF NEW.tipo_fuente = 'Oficial de la organización'
        AND NEW.clasificacion_evidencia = 'Tercero'
    THEN
        SET NEW.clasificacion_evidencia = 'Oficial del cliente';
    END IF;
END//

CREATE DEFINER = 'preverix_version_definer'@'localhost'
TRIGGER trg_fuentes_clasificacion_bu
BEFORE UPDATE ON fuentes
FOR EACH ROW
BEGIN
    DECLARE v_cargos_incompatibles INT DEFAULT 0;
    DECLARE v_personas_incompatibles INT DEFAULT 0;

    IF NEW.tipo_fuente <> OLD.tipo_fuente
        OR NEW.es_simulada <> OLD.es_simulada
    THEN
        IF NEW.tipo_fuente = 'Oficial de la organización' THEN
            SELECT COUNT(*)
              INTO v_cargos_incompatibles
              FROM cargos
             WHERE fuente_id = OLD.fuente_id
               AND es_simulado = 1;

            SELECT COUNT(*)
              INTO v_personas_incompatibles
              FROM personas
             WHERE fuente_id = OLD.fuente_id
               AND es_simulada = 1;
        ELSE
            SELECT COUNT(*)
              INTO v_cargos_incompatibles
              FROM cargos
             WHERE fuente_id = OLD.fuente_id
               AND es_simulado = 0;

            SELECT COUNT(*)
              INTO v_personas_incompatibles
              FROM personas
             WHERE fuente_id = OLD.fuente_id
               AND es_simulada = 0;
        END IF;

        IF v_cargos_incompatibles > 0 OR v_personas_incompatibles > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La reclasificacion dejaria cargos o personas con una fuente incompatible.';
        END IF;
    END IF;

END//

CREATE DEFINER = 'preverix_version_definer'@'localhost'
TRIGGER trg_cargos_fuente_bi
BEFORE INSERT ON cargos
FOR EACH ROW
BEGIN
    DECLARE v_tipo_fuente VARCHAR(40) DEFAULT NULL;

    IF NEW.fuente_id IS NOT NULL THEN
        SELECT MAX(tipo_fuente)
          INTO v_tipo_fuente
          FROM fuentes
         WHERE fuente_id = NEW.fuente_id;
    END IF;

    IF NEW.es_simulado = 0
        AND (
            NEW.fuente_id IS NULL
            OR v_tipo_fuente IS NULL
            OR v_tipo_fuente <> 'Oficial de la organización'
        )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un cargo real requiere una fuente oficial de la organizacion.';
    END IF;

    IF NEW.es_simulado = 1
        AND v_tipo_fuente = 'Oficial de la organización'
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un cargo simulado no puede asociarse a una fuente oficial.';
    END IF;
END//

CREATE DEFINER = 'preverix_version_definer'@'localhost'
TRIGGER trg_cargos_fuente_bu
BEFORE UPDATE ON cargos
FOR EACH ROW
BEGIN
    DECLARE v_tipo_fuente VARCHAR(40) DEFAULT NULL;
    DECLARE v_vinculos INT DEFAULT 0;

    IF NEW.fuente_id IS NOT NULL THEN
        SELECT MAX(tipo_fuente)
          INTO v_tipo_fuente
          FROM fuentes
         WHERE fuente_id = NEW.fuente_id;
    END IF;

    IF NEW.es_simulado = 0
        AND (
            NEW.fuente_id IS NULL
            OR v_tipo_fuente IS NULL
            OR v_tipo_fuente <> 'Oficial de la organización'
        )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un cargo real requiere una fuente oficial de la organizacion.';
    END IF;

    IF NEW.es_simulado = 1
        AND v_tipo_fuente = 'Oficial de la organización'
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un cargo simulado no puede asociarse a una fuente oficial.';
    END IF;

    IF NEW.es_vacante = 1 AND OLD.es_vacante = 0 THEN
        SELECT COUNT(*)
          INTO v_vinculos
          FROM vinculos
         WHERE cargo_id = OLD.cargo_id;

        IF v_vinculos > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Una vacante no puede tener vinculos asociados.';
        END IF;
    END IF;
END//

CREATE DEFINER = 'preverix_version_definer'@'localhost'
TRIGGER trg_vinculos_integridad_bi
BEFORE INSERT ON vinculos
FOR EACH ROW
BEGIN
    DECLARE v_persona_simulada TINYINT(1);
    DECLARE v_cargo_simulado TINYINT(1);
    DECLARE v_cargo_vacante TINYINT(1);
    DECLARE v_fuente_simulada TINYINT(1);
    DECLARE v_organizacion_simulada TINYINT(1);

    SELECT es_simulada
      INTO v_persona_simulada
      FROM personas
     WHERE persona_id = NEW.persona_id;

    SELECT es_simulada
      INTO v_fuente_simulada
      FROM fuentes
     WHERE fuente_id = NEW.fuente_id;
    SELECT es_simulada
      INTO v_organizacion_simulada
      FROM organizaciones
     WHERE organizacion_id = NEW.organizacion_id;

    IF NEW.cargo_id IS NOT NULL THEN
        SELECT es_simulado, es_vacante
          INTO v_cargo_simulado, v_cargo_vacante
          FROM cargos
         WHERE cargo_id = NEW.cargo_id;
    ELSE
        SET v_cargo_simulado = v_persona_simulada;
        SET v_cargo_vacante = 0;
    END IF;

    IF v_persona_simulada <> v_fuente_simulada
        OR v_cargo_simulado <> v_persona_simulada
        OR v_organizacion_simulada <> v_persona_simulada
        OR v_cargo_vacante = 1
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El vinculo mezcla entidades reales y simuladas o apunta a una vacante.';
    END IF;
END//

CREATE DEFINER = 'preverix_version_definer'@'localhost'
TRIGGER trg_vinculos_integridad_bu
BEFORE UPDATE ON vinculos
FOR EACH ROW
BEGIN
    DECLARE v_persona_simulada TINYINT(1);
    DECLARE v_cargo_simulado TINYINT(1);
    DECLARE v_cargo_vacante TINYINT(1);
    DECLARE v_fuente_simulada TINYINT(1);
    DECLARE v_organizacion_simulada TINYINT(1);

    SELECT es_simulada
      INTO v_persona_simulada
      FROM personas
     WHERE persona_id = NEW.persona_id;

    SELECT es_simulada
      INTO v_fuente_simulada
      FROM fuentes
     WHERE fuente_id = NEW.fuente_id;
    SELECT es_simulada
      INTO v_organizacion_simulada
      FROM organizaciones
     WHERE organizacion_id = NEW.organizacion_id;

    IF NEW.cargo_id IS NOT NULL THEN
        SELECT es_simulado, es_vacante
          INTO v_cargo_simulado, v_cargo_vacante
          FROM cargos
         WHERE cargo_id = NEW.cargo_id;
    ELSE
        SET v_cargo_simulado = v_persona_simulada;
        SET v_cargo_vacante = 0;
    END IF;

    IF v_persona_simulada <> v_fuente_simulada
        OR v_cargo_simulado <> v_persona_simulada
        OR v_organizacion_simulada <> v_persona_simulada
        OR v_cargo_vacante = 1
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El vinculo mezcla entidades reales y simuladas o apunta a una vacante.';
    END IF;
END//

CREATE DEFINER = 'preverix_version_definer'@'localhost'
TRIGGER trg_personas_fuente_bi
BEFORE INSERT ON personas
FOR EACH ROW
BEGIN
    DECLARE v_tipo_fuente VARCHAR(40) DEFAULT NULL;

    IF NEW.fuente_id IS NOT NULL THEN
        SELECT MAX(tipo_fuente)
          INTO v_tipo_fuente
          FROM fuentes
         WHERE fuente_id = NEW.fuente_id;
    END IF;

    IF NEW.es_simulada = 0
        AND (
            NEW.fuente_id IS NULL
            OR v_tipo_fuente IS NULL
            OR v_tipo_fuente <> 'Oficial de la organización'
        )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una persona real requiere una fuente oficial de la organizacion.';
    END IF;

    IF NEW.es_simulada = 1
        AND v_tipo_fuente = 'Oficial de la organización'
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una persona simulada no puede asociarse a una fuente oficial.';
    END IF;
END//

CREATE DEFINER = 'preverix_version_definer'@'localhost'
TRIGGER trg_personas_fuente_bu
BEFORE UPDATE ON personas
FOR EACH ROW
BEGIN
    DECLARE v_tipo_fuente VARCHAR(40) DEFAULT NULL;

    IF NEW.fuente_id IS NOT NULL THEN
        SELECT MAX(tipo_fuente)
          INTO v_tipo_fuente
          FROM fuentes
         WHERE fuente_id = NEW.fuente_id;
    END IF;

    IF NEW.es_simulada = 0
        AND (
            NEW.fuente_id IS NULL
            OR v_tipo_fuente IS NULL
            OR v_tipo_fuente <> 'Oficial de la organización'
        )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una persona real requiere una fuente oficial de la organizacion.';
    END IF;

    IF NEW.es_simulada = 1
        AND v_tipo_fuente = 'Oficial de la organización'
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una persona simulada no puede asociarse a una fuente oficial.';
    END IF;
END//

-- Invocar este procedimiento fuera de una transacción iniciada por la aplicación.
CREATE DEFINER = 'preverix_version_definer'@'localhost'
PROCEDURE registrar_version_afirmacion(
    IN p_organizacion_id INT UNSIGNED,
    IN p_expediente_id INT UNSIGNED,
    IN p_fuente_id INT UNSIGNED,
    IN p_afirmacion_anterior_id INT UNSIGNED,
    IN p_cargo_id INT UNSIGNED,
    IN p_celda_matriz_id INT UNSIGNED,
    IN p_sujeto VARCHAR(255),
    IN p_atributo VARCHAR(255),
    IN p_valor TEXT,
    IN p_estado_evidencia VARCHAR(100),
    IN p_estado_vigencia VARCHAR(100),
    IN p_fecha_creacion DATETIME,
    IN p_motivo_correccion TEXT,
    IN p_fuentes_json LONGTEXT,
    OUT p_nueva_afirmacion_id INT UNSIGNED
)
SQL SECURITY DEFINER
MODIFIES SQL DATA
BEGIN
    DECLARE v_parent_found INT DEFAULT 0;
    DECLARE v_parent_version INT UNSIGNED DEFAULT 0;
    DECLARE v_parent_estado_vigencia VARCHAR(100);
    DECLARE v_parent_es_historico TINYINT(1);
    DECLARE v_parent_organizacion_id INT UNSIGNED;
    DECLARE v_children INT DEFAULT 0;
    DECLARE v_active_versions INT DEFAULT 0;
    DECLARE v_origenes_independientes INT DEFAULT 0;
    DECLARE v_fuente_principal_real INT DEFAULT 0;
    DECLARE v_new_version INT UNSIGNED DEFAULT 1;
    DECLARE v_fuentes_count INT DEFAULT 0;
    DECLARE v_index INT DEFAULT 0;
    DECLARE v_item_path VARCHAR(100);
    DECLARE v_fuente_path VARCHAR(120);
    DECLARE v_resultado_path VARCHAR(180);
    DECLARE v_motivo_path VARCHAR(180);
    DECLARE v_fuente_type VARCHAR(20);
    DECLARE v_resultado_type VARCHAR(20);
    DECLARE v_motivo_type VARCHAR(20);
    DECLARE v_fuente_id BIGINT UNSIGNED;
    DECLARE v_resultado VARCHAR(32);
    DECLARE v_motivo TEXT;
    DECLARE v_fuente_principal_encontrada TINYINT(1) DEFAULT 0;
    DECLARE v_transaccion_iniciada TINYINT(1) DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        IF v_transaccion_iniciada = 1 THEN
            ROLLBACK;
        END IF;
        RESIGNAL;
    END;

    IF p_organizacion_id IS NULL
        OR p_fuente_id IS NULL
        OR p_sujeto IS NULL
        OR CHAR_LENGTH(TRIM(p_sujeto)) = 0
        OR p_atributo IS NULL
        OR CHAR_LENGTH(TRIM(p_atributo)) = 0
        OR p_valor IS NULL
        OR p_fecha_creacion IS NULL
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Faltan datos obligatorios de la afirmacion.';
    END IF;

    IF p_estado_evidencia IS NULL OR p_estado_evidencia NOT IN (
        'Confirmado por el cliente',
        'Declarado por el profesional',
        'Corroborado por fuentes independientes',
        'Reportado por tercero',
        'Sugerido por PREVERIX',
        'Pendiente o en conflicto',
        'Validado por el usuario'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Estado de evidencia no permitido.';
    END IF;

    IF p_estado_vigencia IS NULL OR p_estado_vigencia NOT IN (
        'Vigente con evidencia',
        'Vigencia pendiente'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una nueva version no puede iniciarse como Historico.';
    END IF;

    IF p_fuentes_json IS NULL
        OR JSON_VALID(p_fuentes_json) = 0
        OR JSON_TYPE(p_fuentes_json) <> 'ARRAY'
        OR JSON_LENGTH(p_fuentes_json) = 0
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Las fuentes asociadas deben ser un arreglo JSON no vacio.';
    END IF;

    IF p_afirmacion_anterior_id IS NULL THEN
        IF p_motivo_correccion IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La version inicial no tiene motivo de correccion.';
        END IF;
    ELSEIF p_motivo_correccion IS NULL
        OR CHAR_LENGTH(TRIM(p_motivo_correccion)) = 0
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Toda correccion requiere un motivo no vacio.';
    END IF;

    SET v_fuentes_count = JSON_LENGTH(p_fuentes_json);
    WHILE v_index < v_fuentes_count DO
        SET v_item_path = CONCAT('$[', v_index, ']');
        SET v_fuente_path = CONCAT(v_item_path, '.fuente_id');
        SET v_resultado_path = CONCAT(v_item_path, '.resultado_revision_independencia');
        SET v_motivo_path = CONCAT(v_item_path, '.motivo_revision_independencia');

        IF JSON_TYPE(JSON_EXTRACT(p_fuentes_json, v_item_path)) <> 'OBJECT' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Cada fuente asociada debe ser un objeto JSON.';
        END IF;

        SET v_fuente_type = JSON_TYPE(JSON_EXTRACT(p_fuentes_json, v_fuente_path));
        SET v_resultado_type = JSON_TYPE(JSON_EXTRACT(p_fuentes_json, v_resultado_path));
        SET v_motivo_type = JSON_TYPE(JSON_EXTRACT(p_fuentes_json, v_motivo_path));

        IF v_fuente_type IS NULL OR v_fuente_type <> 'INTEGER' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Cada fuente asociada requiere un fuente_id entero.';
        END IF;

        IF v_resultado_type IS NULL OR v_resultado_type <> 'STRING' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Cada fuente asociada requiere un resultado de revision.';
        END IF;

        IF v_motivo_type IS NULL OR v_motivo_type <> 'STRING' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Cada fuente asociada requiere un motivo de revision.';
        END IF;

        SET v_fuente_id = CAST(
            JSON_UNQUOTE(JSON_EXTRACT(p_fuentes_json, v_fuente_path))
            AS UNSIGNED
        );
        SET v_resultado = JSON_UNQUOTE(
            JSON_EXTRACT(p_fuentes_json, v_resultado_path)
        );
        SET v_motivo = JSON_UNQUOTE(
            JSON_EXTRACT(p_fuentes_json, v_motivo_path)
        );

        IF v_fuente_id = 0 OR v_fuente_id > 4294967295 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'El fuente_id asociado esta fuera de rango.';
        END IF;

        IF v_resultado NOT IN (
            'Independiente',
            'Dependiente',
            'No determinada',
            'No aplica'
        ) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Resultado de independencia no permitido.';
        END IF;

        IF v_motivo IS NULL OR CHAR_LENGTH(TRIM(v_motivo)) = 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'El motivo de revision de cada fuente es obligatorio.';
        END IF;

        IF v_fuente_id = p_fuente_id THEN
            SET v_fuente_principal_encontrada = 1;
        END IF;

        SET v_index = v_index + 1;
    END WHILE;

    IF v_fuente_principal_encontrada = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La fuente principal debe estar en las fuentes asociadas.';
    END IF;

    START TRANSACTION;
    SET v_transaccion_iniciada = 1;

    IF p_estado_evidencia = 'Confirmado por el cliente' THEN
        SELECT COUNT(*)
          INTO v_fuente_principal_real
          FROM fuentes
         WHERE fuente_id = p_fuente_id
           AND tipo_fuente = 'Oficial de la organización'
           AND es_simulada = 0;

        IF v_fuente_principal_real <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La fuente principal debe ser oficial de la organizacion.';
        END IF;
    END IF;

    IF p_afirmacion_anterior_id IS NOT NULL THEN
        SELECT COUNT(*)
          INTO v_parent_found
          FROM afirmaciones
         WHERE afirmacion_id = p_afirmacion_anterior_id;

        IF v_parent_found <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La version anterior indicada no existe.';
        END IF;

        SELECT version, estado_vigencia, es_historico, organizacion_id
          INTO v_parent_version, v_parent_estado_vigencia,
               v_parent_es_historico, v_parent_organizacion_id
          FROM afirmaciones
         WHERE afirmacion_id = p_afirmacion_anterior_id
         FOR UPDATE;

        IF v_parent_organizacion_id <> p_organizacion_id THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Una nueva version debe conservar la organizacion de la afirmacion.';
        END IF;

        IF v_parent_estado_vigencia = 'Histórico'
            OR v_parent_es_historico <> 0
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La version anterior ya no esta activa.';
        END IF;

        SELECT COUNT(*)
          INTO v_children
          FROM afirmaciones
         WHERE afirmacion_anterior_id = p_afirmacion_anterior_id;

        IF v_children <> 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La version indicada ya tiene una correccion.';
        END IF;

        WITH RECURSIVE cadena AS (
            SELECT afirmacion_id, afirmacion_anterior_id, estado_vigencia, es_historico
              FROM afirmaciones
             WHERE afirmacion_id = p_afirmacion_anterior_id
            UNION ALL
            SELECT anterior.afirmacion_id,
                   anterior.afirmacion_anterior_id,
                   anterior.estado_vigencia,
                   anterior.es_historico
              FROM afirmaciones AS anterior
              JOIN cadena AS actual
                ON actual.afirmacion_anterior_id = anterior.afirmacion_id
        )
        SELECT SUM(
                   CASE
                       WHEN estado_vigencia <> 'Histórico' AND es_historico = 0 THEN 1
                       ELSE 0
                   END
               )
          INTO v_active_versions
          FROM cadena;

        IF v_active_versions <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La cadena debe tener exactamente una version activa.';
        END IF;

        SET v_new_version = v_parent_version + 1;
    END IF;

    IF p_expediente_id IS NOT NULL THEN
        SELECT COUNT(*)
          INTO v_parent_found
          FROM expedientes
         WHERE expediente_id = p_expediente_id
           AND organizacion_id = p_organizacion_id;

        IF v_parent_found <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'El expediente debe pertenecer a la organizacion indicada.';
        END IF;
    END IF;

    IF p_celda_matriz_id IS NOT NULL AND p_expediente_id IS NOT NULL THEN
        SELECT COUNT(*)
          INTO v_parent_found
          FROM celdas_matriz
         WHERE celda_matriz_id = p_celda_matriz_id
           AND expediente_id = p_expediente_id;

        IF v_parent_found <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La celda debe pertenecer al expediente indicado.';
        END IF;
    END IF;

    INSERT INTO afirmaciones (
        organizacion_id,
        expediente_id,
        fuente_id,
        afirmacion_anterior_id,
        cargo_id,
        celda_matriz_id,
        sujeto,
        atributo,
        valor,
        estado_evidencia,
        estado_vigencia,
        version,
        fecha_creacion,
        motivo_correccion,
        es_historico
    ) VALUES (
        p_organizacion_id,
        p_expediente_id,
        p_fuente_id,
        p_afirmacion_anterior_id,
        p_cargo_id,
        p_celda_matriz_id,
        p_sujeto,
        p_atributo,
        p_valor,
        p_estado_evidencia,
        p_estado_vigencia,
        v_new_version,
        p_fecha_creacion,
        p_motivo_correccion,
        0
    );

    SET p_nueva_afirmacion_id = LAST_INSERT_ID();

    SET v_index = 0;
    WHILE v_index < v_fuentes_count DO
        SET v_item_path = CONCAT('$[', v_index, ']');
        SET v_fuente_path = CONCAT(v_item_path, '.fuente_id');
        SET v_resultado_path = CONCAT(v_item_path, '.resultado_revision_independencia');
        SET v_motivo_path = CONCAT(v_item_path, '.motivo_revision_independencia');

        SET v_fuente_id = CAST(
            JSON_UNQUOTE(JSON_EXTRACT(p_fuentes_json, v_fuente_path))
            AS UNSIGNED
        );
        SET v_resultado = JSON_UNQUOTE(
            JSON_EXTRACT(p_fuentes_json, v_resultado_path)
        );
        SET v_motivo = JSON_UNQUOTE(
            JSON_EXTRACT(p_fuentes_json, v_motivo_path)
        );

        INSERT INTO afirmacion_fuente (
            afirmacion_id,
            fuente_id,
            resultado_revision_independencia,
            motivo_revision_independencia
        ) VALUES (
            p_nueva_afirmacion_id,
            v_fuente_id,
            v_resultado,
            v_motivo
        );

        SET v_index = v_index + 1;
    END WHILE;

    IF p_estado_evidencia = 'Corroborado por fuentes independientes' THEN
        SELECT COUNT(DISTINCT fuente.origen_fuente)
          INTO v_origenes_independientes
          FROM afirmacion_fuente AS asociacion
          JOIN fuentes AS fuente
            ON fuente.fuente_id = asociacion.fuente_id
         WHERE asociacion.afirmacion_id = p_nueva_afirmacion_id
           AND asociacion.resultado_revision_independencia = 'Independiente'
           AND fuente.tipo_fuente IN (
               'Oficial de la organización',
               'Pública de terceros'
           )
           AND fuente.es_simulada = 0
           AND fuente.origen_fuente IS NOT NULL
           AND CHAR_LENGTH(TRIM(fuente.origen_fuente)) > 0;

        IF v_origenes_independientes < 2 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La corroboracion requiere dos origenes independientes registrados.';
        END IF;
    END IF;

    IF p_afirmacion_anterior_id IS NOT NULL THEN
        UPDATE afirmaciones
           SET estado_vigencia = 'Histórico',
               es_historico = 1
         WHERE afirmacion_id = p_afirmacion_anterior_id
           AND estado_vigencia <> 'Histórico'
           AND es_historico = 0;

        IF ROW_COUNT() <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'No se pudo historizar atomicamente la version anterior.';
        END IF;
    END IF;

    COMMIT;
    SET v_transaccion_iniciada = 0;
END//

CREATE DEFINER = 'preverix_version_definer'@'localhost'
PROCEDURE registrar_descarte_extraccion(
    IN p_fuente_id INT UNSIGNED,
    IN p_codigo_vr VARCHAR(5),
    IN p_motivo TEXT
)
SQL SECURITY DEFINER
MODIFIES SQL DATA
BEGIN
    IF p_fuente_id IS NULL
        OR p_codigo_vr IS NULL
        OR p_codigo_vr NOT IN (
            'VR-1', 'VR-2', 'VR-3', 'VR-4',
            'VR-5', 'VR-6', 'VR-7', 'VR-8'
        )
        OR p_motivo IS NULL
        OR CHAR_LENGTH(TRIM(p_motivo)) = 0
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El descarte requiere fuente, codigo VR y motivo.';
    END IF;

    INSERT INTO descartes_extraccion (fuente_id, codigo_vr, motivo)
    VALUES (p_fuente_id, p_codigo_vr, p_motivo);
END//

CREATE DEFINER = 'preverix_version_definer'@'localhost'
PROCEDURE registrar_extraccion_verificada(
    IN p_organizacion_id INT UNSIGNED,
    IN p_expediente_id INT UNSIGNED,
    IN p_fuente_id INT UNSIGNED,
    IN p_sujeto_tipo VARCHAR(20),
    IN p_sujeto VARCHAR(255),
    IN p_atributo VARCHAR(255),
    IN p_valor TEXT,
    IN p_texto_literal TEXT,
    IN p_texto_fuente LONGTEXT,
    IN p_instrucciones_json LONGTEXT,
    IN p_idioma VARCHAR(20),
    IN p_traduccion_es TEXT,
    IN p_es_inferencia TINYINT(1),
    IN p_es_vacante TINYINT(1),
    IN p_cargo_id INT UNSIGNED,
    IN p_persona_id INT UNSIGNED,
    IN p_nuevo_cargo_json LONGTEXT,
    IN p_nueva_persona_json LONGTEXT,
    IN p_crear_vinculo TINYINT(1),
    IN p_celda_matriz_id INT UNSIGNED,
    OUT p_nueva_afirmacion_id INT UNSIGNED,
    OUT p_insertada TINYINT(1),
    OUT p_descartada TINYINT(1),
    OUT p_codigo_vr VARCHAR(5),
    OUT p_motivo_descarte TEXT
)
SQL SECURITY DEFINER
MODIFIES SQL DATA
COMMENT 'preverix_extraction_atomic_v1'
etapa: BEGIN
    DECLARE v_tipo_fuente VARCHAR(40);
    DECLARE v_clasificacion VARCHAR(40);
    DECLARE v_fuente_simulada TINYINT(1);
    DECLARE v_identificador_fuente VARCHAR(100);
    DECLARE v_fecha_dato DATE;
    DECLARE v_inferencia TINYINT(1) DEFAULT 0;
    DECLARE v_estado_evidencia VARCHAR(100);
    DECLARE v_estado_vigencia VARCHAR(100);
    DECLARE v_clave_idempotencia CHAR(64);
    DECLARE v_identificador_entidad VARCHAR(100);
    DECLARE v_organizacion_efectiva INT UNSIGNED;
    DECLARE v_cargo_id INT UNSIGNED;
    DECLARE v_cargo_extraccion INT UNSIGNED;
    DECLARE v_persona_id INT UNSIGNED;
    DECLARE v_vinculo_id INT UNSIGNED;
    DECLARE v_existente INT UNSIGNED;
    DECLARE v_filas INT DEFAULT 0;
    DECLARE v_titulo VARCHAR(255);
    DECLARE v_idioma_titulo VARCHAR(20);
    DECLARE v_traduccion_titulo VARCHAR(255);
    DECLARE v_familia VARCHAR(255);
    DECLARE v_nivel VARCHAR(100);
    DECLARE v_nombre VARCHAR(255);
    DECLARE v_cargo_vacante TINYINT(1) DEFAULT 0;
    DECLARE v_index_instruccion INT DEFAULT 0;
    DECLARE v_count_instrucciones INT DEFAULT 0;
    DECLARE v_instruccion TEXT;
    DECLARE v_texto_literal_normalizado TEXT;
    DECLARE v_texto_fuente_normalizado LONGTEXT;
    DECLARE v_valor_normalizado TEXT;
    DECLARE v_transaccion TINYINT(1) DEFAULT 0;
    DECLARE v_propietario_transaccion TINYINT(1) DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        IF v_transaccion = 1 THEN
            ROLLBACK;
        END IF;
        RESIGNAL;
    END;

    SET p_nueva_afirmacion_id = NULL;
    SET p_insertada = 0;
    SET p_descartada = 0;
    SET p_codigo_vr = NULL;
    SET p_motivo_descarte = NULL;

    IF p_organizacion_id IS NULL
        OR p_fuente_id IS NULL
        OR p_sujeto_tipo IS NULL
        OR p_sujeto_tipo NOT IN ('organizacion', 'cargo', 'persona')
        OR p_sujeto IS NULL OR CHAR_LENGTH(TRIM(p_sujeto)) = 0
        OR p_atributo IS NULL OR CHAR_LENGTH(TRIM(p_atributo)) = 0
        OR p_valor IS NULL OR CHAR_LENGTH(TRIM(p_valor)) = 0
        OR p_texto_literal IS NULL OR CHAR_LENGTH(TRIM(p_texto_literal)) = 0
        OR p_texto_fuente IS NULL OR CHAR_LENGTH(TRIM(p_texto_fuente)) = 0
        OR p_instrucciones_json IS NULL
        OR JSON_VALID(p_instrucciones_json) = 0
        OR JSON_TYPE(p_instrucciones_json) <> 'ARRAY'
        OR p_idioma IS NULL OR CHAR_LENGTH(TRIM(p_idioma)) = 0
        OR p_idioma NOT IN ('es', 'en')
        OR p_atributo IS NULL OR p_atributo NOT IN (
            'titulo', 'familia', 'nivel', 'sede',
            'funcion', 'vinculo', 'canal', 'experiencia'
        )
        OR p_es_inferencia IS NULL OR p_es_inferencia NOT IN (0, 1)
        OR p_es_vacante IS NULL OR p_es_vacante NOT IN (0, 1)
        OR p_crear_vinculo IS NULL OR p_crear_vinculo NOT IN (0, 1)
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La extraccion verificada tiene datos obligatorios invalidos.';
    END IF;

    IF COALESCE(@preverix_extraction_batch_transaction, 0) <> 1 THEN
        START TRANSACTION;
        SET v_transaccion = 1;
        SET v_propietario_transaccion = 1;
    END IF;

    BEGIN
        DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_tipo_fuente = NULL;
        SELECT tipo_fuente, clasificacion_evidencia, es_simulada,
               identificador_visible, fecha_dato
          INTO v_tipo_fuente, v_clasificacion, v_fuente_simulada,
               v_identificador_fuente, v_fecha_dato
          FROM fuentes
         WHERE fuente_id = p_fuente_id
         FOR UPDATE;
    END;

    IF v_tipo_fuente IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La fuente de la extraccion no existe.';
    END IF;

    SET v_texto_literal_normalizado =
        REGEXP_REPLACE(TRIM(p_texto_literal), '[[:space:]]+', ' ');
    SET v_texto_fuente_normalizado =
        REGEXP_REPLACE(TRIM(p_texto_fuente), '[[:space:]]+', ' ');
    SET v_valor_normalizado =
        REGEXP_REPLACE(TRIM(p_valor), '[[:space:]]+', ' ');

    IF LOCATE(
        BINARY v_texto_literal_normalizado,
        BINARY v_texto_fuente_normalizado
    ) = 0 THEN
        SET p_descartada = 1;
        SET p_codigo_vr = 'VR-2';
        SET p_motivo_descarte = 'El texto literal no aparece en la fuente después de normalizar espacios.';
        INSERT INTO descartes_extraccion (fuente_id, codigo_vr, motivo)
        VALUES (p_fuente_id, p_codigo_vr, p_motivo_descarte);
        IF v_propietario_transaccion = 1 THEN
            COMMIT;
            SET v_transaccion = 0;
        END IF;
        LEAVE etapa;
    END IF;

    SET v_count_instrucciones = JSON_LENGTH(p_instrucciones_json);
    SET v_index_instruccion = 0;
    WHILE v_index_instruccion < v_count_instrucciones DO
        SET v_instruccion = JSON_UNQUOTE(
            JSON_EXTRACT(
                p_instrucciones_json,
                CONCAT('$[', v_index_instruccion, ']')
            )
        );

        IF v_instruccion IS NULL OR JSON_TYPE(
            JSON_EXTRACT(
                p_instrucciones_json,
                CONCAT('$[', v_index_instruccion, ']')
            )
        ) <> 'STRING'
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'instrucciones_detectadas debe contener solo cadenas.';
        END IF;

        IF LOCATE(
            BINARY v_texto_literal_normalizado,
            BINARY REGEXP_REPLACE(TRIM(v_instruccion), '[[:space:]]+', ' ')
        ) > 0 THEN
            SET p_descartada = 1;
            SET p_codigo_vr = 'VR-6';
            SET p_motivo_descarte = 'El texto literal forma parte de una instrucción detectada y no se ejecuta.';
            INSERT INTO descartes_extraccion (fuente_id, codigo_vr, motivo)
            VALUES (p_fuente_id, p_codigo_vr, p_motivo_descarte);
            IF v_propietario_transaccion = 1 THEN
                COMMIT;
                SET v_transaccion = 0;
            END IF;
            LEAVE etapa;
        END IF;

        SET v_index_instruccion = v_index_instruccion + 1;
    END WHILE;

    IF p_atributo = 'experiencia'
        AND (
            p_sujeto_tipo = 'cargo'
            OR p_nuevo_cargo_json IS NOT NULL
            OR p_crear_vinculo = 1
        )
    THEN
        SET p_descartada = 1;
        SET p_codigo_vr = 'VR-5';
        SET p_motivo_descarte = 'La experiencia no crea ni modifica un cargo o vínculo actual.';
        INSERT INTO descartes_extraccion (fuente_id, codigo_vr, motivo)
        VALUES (p_fuente_id, p_codigo_vr, p_motivo_descarte);
        IF v_propietario_transaccion = 1 THEN
            COMMIT;
            SET v_transaccion = 0;
        END IF;
        LEAVE etapa;
    END IF;

    IF p_es_vacante = 1
        AND (
            p_sujeto_tipo <> 'cargo'
            OR p_atributo = 'experiencia'
            OR p_crear_vinculo = 1
            OR p_persona_id IS NOT NULL
            OR p_nueva_persona_json IS NOT NULL
        )
    THEN
        SET p_descartada = 1;
        SET p_codigo_vr = 'VR-5';
        SET p_motivo_descarte = 'La vacante debe ser un cargo sin titular y nunca crear un vínculo.';
        INSERT INTO descartes_extraccion (fuente_id, codigo_vr, motivo)
        VALUES (p_fuente_id, p_codigo_vr, p_motivo_descarte);
        IF v_propietario_transaccion = 1 THEN
            COMMIT;
            SET v_transaccion = 0;
        END IF;
        LEAVE etapa;
    END IF;

    IF v_fuente_simulada = 1 THEN
        IF v_tipo_fuente <> 'Simulada'
            OR v_identificador_fuente IS NULL
            OR BINARY LEFT(v_identificador_fuente, 5) <> BINARY 'DEMO-'
            OR p_expediente_id IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'VR-8: una fuente simulada no puede respaldar datos reales ni un expediente.';
        END IF;

        SELECT COUNT(*)
          INTO v_filas
          FROM organizaciones
         WHERE organizacion_id = 2
           AND identificador_visible = 'DEMO-ORG-DIA4'
           AND es_simulada = 1;
        IF v_filas <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La organización demostrativa esperada (ID 2) no existe o no coincide.';
        END IF;
        SET v_organizacion_efectiva = 2;
    ELSE
        SELECT organizacion_id
          INTO v_organizacion_efectiva
          FROM organizaciones
         WHERE organizacion_id = p_organizacion_id
           AND es_simulada = 0;

        IF v_organizacion_efectiva IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La organización real de la fuente no existe o es simulada.';
        END IF;
    END IF;

    IF v_fuente_simulada = 0
        AND v_clasificacion = 'Oficial del cliente'
        AND v_tipo_fuente <> 'Oficial de la organización'
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una fuente real clasificada como oficial del cliente debe ser oficial de la organización.';
    END IF;

    IF p_atributo = 'titulo'
        AND LOCATE(BINARY v_valor_normalizado, BINARY v_texto_fuente_normalizado) = 0
    THEN
        SET v_inferencia = 1;
    END IF;
    IF p_es_inferencia = 1 THEN
        SET v_inferencia = 1;
    END IF;

    IF v_inferencia = 1 THEN
        SET v_estado_evidencia = 'Sugerido por PREVERIX';
    ELSEIF v_clasificacion = 'Oficial del cliente'
        AND (
            (v_fuente_simulada = 0
                AND v_tipo_fuente = 'Oficial de la organización')
            OR v_fuente_simulada = 1
        )
    THEN
        SET v_estado_evidencia = 'Confirmado por el cliente';
    ELSEIF v_clasificacion = 'Declaración del profesional' THEN
        SET v_estado_evidencia = 'Declarado por el profesional';
    ELSE
        SET v_estado_evidencia = 'Reportado por tercero';
    END IF;

    SET v_estado_vigencia = IF(
        v_fecha_dato IS NULL,
        'Vigencia pendiente',
        'Vigente con evidencia'
    );

    SET v_clave_idempotencia = SHA2(
        CONCAT_WS(
            CHAR(31),
            p_fuente_id,
            REGEXP_REPLACE(LOWER(TRIM(p_sujeto)), '[[:space:]]+', ' '),
            REGEXP_REPLACE(LOWER(TRIM(p_atributo)), '[[:space:]]+', ' '),
            REGEXP_REPLACE(LOWER(TRIM(p_valor)), '[[:space:]]+', ' ')
        ),
        256
    );

    SELECT MAX(afirmacion_id)
      INTO p_nueva_afirmacion_id
      FROM afirmacion_extraccion
     WHERE clave_idempotencia = v_clave_idempotencia;

    IF p_nueva_afirmacion_id IS NOT NULL THEN
        IF v_propietario_transaccion = 1 THEN
            COMMIT;
            SET v_transaccion = 0;
        END IF;
        LEAVE etapa;
    END IF;

    SELECT COUNT(*)
      INTO v_filas
      FROM organizaciones
     WHERE organizacion_id = v_organizacion_efectiva;
    IF v_filas <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La organizacion de la extraccion no existe.';
    END IF;

    IF p_expediente_id IS NOT NULL THEN
        SELECT COUNT(*)
          INTO v_filas
          FROM expedientes
         WHERE expediente_id = p_expediente_id
            AND organizacion_id = v_organizacion_efectiva;
        IF v_filas <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'El expediente debe pertenecer a la organizacion indicada.';
        END IF;
    END IF;

    IF p_celda_matriz_id IS NOT NULL THEN
        SELECT COUNT(*)
          INTO v_filas
          FROM celdas_matriz
         WHERE celda_matriz_id = p_celda_matriz_id
           AND expediente_id = p_expediente_id;
        IF v_filas <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La celda debe pertenecer al expediente indicado.';
        END IF;
    END IF;

    SELECT MAX(afirmacion_id)
      INTO v_existente
      FROM afirmaciones
     WHERE fuente_id = p_fuente_id
       AND REGEXP_REPLACE(LOWER(TRIM(sujeto)), '[[:space:]]+', ' ')
            = REGEXP_REPLACE(LOWER(TRIM(p_sujeto)), '[[:space:]]+', ' ')
       AND REGEXP_REPLACE(LOWER(TRIM(atributo)), '[[:space:]]+', ' ')
            = REGEXP_REPLACE(LOWER(TRIM(p_atributo)), '[[:space:]]+', ' ')
       AND REGEXP_REPLACE(LOWER(TRIM(valor)), '[[:space:]]+', ' ')
            = REGEXP_REPLACE(LOWER(TRIM(p_valor)), '[[:space:]]+', ' ');

    IF v_existente IS NOT NULL THEN
        SET p_nueva_afirmacion_id = v_existente;
        SELECT MAX(cargo_id)
          INTO v_cargo_id
          FROM afirmaciones
         WHERE afirmacion_id = v_existente;
        SELECT COUNT(*), MAX(cargo_id), MAX(persona_id), MAX(vinculo_id)
          INTO v_filas, v_cargo_extraccion, v_persona_id, v_vinculo_id
          FROM afirmacion_extraccion
         WHERE afirmacion_id = v_existente;

        IF v_filas > 0 THEN
            IF NOT (v_cargo_extraccion <=> v_cargo_id)
                OR (p_cargo_id IS NOT NULL AND NOT (p_cargo_id <=> v_cargo_id))
                OR (p_persona_id IS NOT NULL AND NOT (p_persona_id <=> v_persona_id))
            THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'La afirmación existente tiene asociaciones distintas; no se sobrescriben.';
            END IF;

            IF v_vinculo_id IS NOT NULL AND NOT EXISTS (
                SELECT 1
                  FROM vinculos
                 WHERE vinculo_id = v_vinculo_id
                   AND persona_id <=> v_persona_id
                   AND organizacion_id = v_organizacion_efectiva
                   AND cargo_id <=> v_cargo_id
                   AND fuente_id = p_fuente_id
            ) THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'El vínculo persistido no coincide con la afirmación existente.';
            END IF;

            IF p_crear_vinculo = 1 AND v_vinculo_id IS NULL THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'La afirmación existente no se puede reprocesar con un vínculo nuevo.';
            END IF;

            IF v_propietario_transaccion = 1 THEN
                COMMIT;
                SET v_transaccion = 0;
            END IF;
            LEAVE etapa;
        END IF;

        SET v_persona_id = p_persona_id;
    ELSE
        SET v_cargo_id = p_cargo_id;
        SET v_persona_id = p_persona_id;

        IF p_nuevo_cargo_json IS NOT NULL THEN
            IF JSON_VALID(p_nuevo_cargo_json) = 0
                OR JSON_TYPE(JSON_EXTRACT(p_nuevo_cargo_json, '$')) <> 'OBJECT'
            THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Los datos del cargo no son un objeto JSON valido.';
            END IF;

            SET v_titulo = JSON_UNQUOTE(JSON_EXTRACT(p_nuevo_cargo_json, '$.titulo_original'));
            SET v_idioma_titulo = JSON_UNQUOTE(JSON_EXTRACT(p_nuevo_cargo_json, '$.idioma_titulo'));
            SET v_traduccion_titulo = IF(
                JSON_TYPE(JSON_EXTRACT(p_nuevo_cargo_json, '$.traduccion_titulo')) = 'NULL',
                NULL,
                JSON_UNQUOTE(JSON_EXTRACT(p_nuevo_cargo_json, '$.traduccion_titulo'))
            );
            SET v_familia = IF(
                JSON_TYPE(JSON_EXTRACT(p_nuevo_cargo_json, '$.familia_funcional')) = 'NULL',
                NULL,
                JSON_UNQUOTE(JSON_EXTRACT(p_nuevo_cargo_json, '$.familia_funcional'))
            );
            SET v_nivel = IF(
                JSON_TYPE(JSON_EXTRACT(p_nuevo_cargo_json, '$.nivel')) = 'NULL',
                NULL,
                JSON_UNQUOTE(JSON_EXTRACT(p_nuevo_cargo_json, '$.nivel'))
            );

            IF v_titulo IS NULL OR CHAR_LENGTH(TRIM(v_titulo)) = 0
                OR v_idioma_titulo IS NULL OR CHAR_LENGTH(TRIM(v_idioma_titulo)) = 0
                OR (v_familia IS NOT NULL AND CHAR_LENGTH(TRIM(v_familia)) = 0)
                OR (v_nivel IS NOT NULL AND CHAR_LENGTH(TRIM(v_nivel)) = 0)
                OR p_cargo_id IS NOT NULL
            THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'El cargo nuevo requiere titulo original e idioma; familia y nivel son opcionales, sin cargo_id previo.';
            END IF;

            IF LOWER(TRIM(p_atributo)) = 'titulo'
                AND BINARY v_titulo <> BINARY p_valor
            THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'VR-5: el titulo original del cargo debe conservar el valor extraido.';
            END IF;

            SET v_identificador_entidad = IF(
                v_fuente_simulada = 1,
                CONCAT(
                    'DEMO-C-',
                    LEFT(SHA2(CONCAT(
                        p_fuente_id, CHAR(31),
                        REGEXP_REPLACE(LOWER(TRIM(p_sujeto)), '[[:space:]]+', ' ')
                    ), 256), 24)
                ),
                NULL
            );

            SELECT MAX(cargo_id)
              INTO v_cargo_id
              FROM cargos
             WHERE (identificador_visible = v_identificador_entidad
                    AND v_identificador_entidad IS NOT NULL)
                OR (fuente_id = p_fuente_id
                    AND es_simulado = 0
                    AND titulo_original = v_titulo
                    AND idioma_titulo = v_idioma_titulo);

            IF v_cargo_id IS NULL THEN
                INSERT INTO cargos (
                    identificador_visible, es_simulado, es_vacante,
                    titulo_original, idioma_titulo, traduccion_titulo,
                    familia_funcional, nivel, fuente_id
                ) VALUES (
                    v_identificador_entidad, v_fuente_simulada, p_es_vacante,
                    v_titulo, v_idioma_titulo, v_traduccion_titulo,
                    v_familia, v_nivel, p_fuente_id
                );
                SET v_cargo_id = LAST_INSERT_ID();
            END IF;
        END IF;

        IF p_nueva_persona_json IS NOT NULL THEN
            IF JSON_VALID(p_nueva_persona_json) = 0
                OR JSON_TYPE(JSON_EXTRACT(p_nueva_persona_json, '$')) <> 'OBJECT'
            THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Los datos de la persona no son un objeto JSON valido.';
            END IF;

            SET v_nombre = JSON_UNQUOTE(JSON_EXTRACT(p_nueva_persona_json, '$.nombre'));
            IF v_nombre IS NULL OR CHAR_LENGTH(TRIM(v_nombre)) = 0
                OR p_persona_id IS NOT NULL
            THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'La persona nueva requiere nombre y no debe recibir persona_id previo.';
            END IF;

            SET v_identificador_entidad = IF(
                v_fuente_simulada = 1,
                CONCAT(
                    'DEMO-P-',
                    LEFT(SHA2(CONCAT(
                        p_fuente_id, CHAR(31),
                        REGEXP_REPLACE(LOWER(TRIM(p_sujeto)), '[[:space:]]+', ' ')
                    ), 256), 24)
                ),
                NULL
            );

            SELECT MAX(persona_id)
              INTO v_persona_id
              FROM personas
             WHERE (
                    (identificador_visible = v_identificador_entidad
                        AND v_identificador_entidad IS NOT NULL)
                    OR (v_fuente_simulada = 0
                        AND es_simulada = 0
                        AND fuente_id = p_fuente_id
                        AND REGEXP_REPLACE(LOWER(TRIM(nombre)), '[[:space:]]+', ' ')
                            = REGEXP_REPLACE(LOWER(TRIM(v_nombre)), '[[:space:]]+', ' '))
                );

            IF v_persona_id IS NULL THEN
                INSERT INTO personas (
                    identificador_visible, nombre, es_simulada, fuente_id
                ) VALUES (
                    v_identificador_entidad, v_nombre, v_fuente_simulada, p_fuente_id
                );
                SET v_persona_id = LAST_INSERT_ID();
            END IF;
        END IF;

        IF p_sujeto_tipo = 'cargo' AND v_cargo_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La afirmacion de cargo requiere un cargo existente o nuevo.';
        END IF;
        IF p_sujeto_tipo = 'persona' AND v_persona_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La afirmacion de persona requiere una persona existente o nueva.';
        END IF;

        IF v_fuente_simulada = 1 THEN
            IF (v_cargo_id IS NOT NULL AND NOT EXISTS (
                    SELECT 1 FROM cargos
                     WHERE cargo_id = v_cargo_id AND es_simulado = 1
                ))
                OR (v_persona_id IS NOT NULL AND NOT EXISTS (
                    SELECT 1 FROM personas
                     WHERE persona_id = v_persona_id AND es_simulada = 1
                ))
            THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'VR-8: la fuente DEMO solo puede vincular entidades simuladas.';
            END IF;
        END IF;

        IF v_fuente_simulada = 0 AND (
            (v_cargo_id IS NOT NULL AND EXISTS (
                SELECT 1 FROM cargos
                 WHERE cargo_id = v_cargo_id AND es_simulado = 1
            ))
            OR (v_persona_id IS NOT NULL AND EXISTS (
                SELECT 1 FROM personas
                 WHERE persona_id = v_persona_id AND es_simulada = 1
            ))
        ) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'VR-8: una fuente real no puede respaldar entidades simuladas.';
        END IF;

        IF p_es_vacante = 1 THEN
            IF v_cargo_id IS NULL OR p_crear_vinculo = 1
                OR NOT EXISTS (
                    SELECT 1 FROM cargos
                     WHERE cargo_id = v_cargo_id AND es_vacante = 1
                )
            THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'VR-6: una vacante requiere cargo vacante y no admite vinculo.';
            END IF;
        END IF;

        IF p_crear_vinculo = 1 THEN
            IF v_persona_id IS NULL OR p_es_vacante = 1 THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'VR-6: el vinculo requiere persona y no puede apuntar a vacante.';
            END IF;

            SELECT MAX(vinculo_id)
              INTO v_vinculo_id
              FROM vinculos
             WHERE persona_id = v_persona_id
               AND organizacion_id = v_organizacion_efectiva
               AND cargo_id <=> v_cargo_id
               AND fuente_id = p_fuente_id;

            IF v_vinculo_id IS NULL THEN
                INSERT INTO vinculos (
                    persona_id, organizacion_id, cargo_id, fuente_id
                ) VALUES (
                    v_persona_id, v_organizacion_efectiva, v_cargo_id, p_fuente_id
                );
                SET v_vinculo_id = LAST_INSERT_ID();
            END IF;
        END IF;

        INSERT INTO afirmaciones (
            organizacion_id, expediente_id, fuente_id, cargo_id,
            celda_matriz_id, sujeto, atributo, valor,
            estado_evidencia, estado_vigencia, version,
            fecha_creacion, motivo_correccion, es_historico
        ) VALUES (
            v_organizacion_efectiva, p_expediente_id, p_fuente_id, v_cargo_id,
            p_celda_matriz_id, p_sujeto, p_atributo, p_valor,
            v_estado_evidencia, v_estado_vigencia, 1,
            CURRENT_TIMESTAMP, NULL, 0
        );
        SET p_nueva_afirmacion_id = LAST_INSERT_ID();

        INSERT INTO afirmacion_fuente (
            afirmacion_id, fuente_id,
            resultado_revision_independencia, motivo_revision_independencia
        ) VALUES (
            p_nueva_afirmacion_id, p_fuente_id,
            'No aplica', 'Fuente principal de la extracción; independencia no evaluada.'
        );
        SET p_insertada = 1;
    END IF;

    IF p_cargo_id IS NOT NULL AND NOT (p_cargo_id <=> v_cargo_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La afirmación existente conserva un cargo_id distinto; no se sobrescribe.';
    END IF;

    IF p_sujeto_tipo = 'cargo' AND v_cargo_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La afirmacion de cargo requiere un cargo DEMO o real registrado.';
    END IF;
    IF p_sujeto_tipo = 'persona' AND v_persona_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La afirmacion de persona requiere una persona DEMO o real registrada.';
    END IF;

    IF v_cargo_id IS NOT NULL THEN
        SELECT es_vacante
          INTO v_cargo_vacante
          FROM cargos
         WHERE cargo_id = v_cargo_id;

        IF v_cargo_vacante <> p_es_vacante THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'VR-6: el indicador de vacante debe coincidir con el cargo registrado.';
        END IF;
    ELSEIF p_es_vacante = 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'VR-6: una vacante debe corresponder a un cargo registrado.';
    END IF;

    IF v_fuente_simulada = 1 THEN
        IF (v_cargo_id IS NOT NULL AND NOT EXISTS (
                SELECT 1 FROM cargos
                 WHERE cargo_id = v_cargo_id AND es_simulado = 1
            ))
            OR (v_persona_id IS NOT NULL AND NOT EXISTS (
                SELECT 1 FROM personas
                 WHERE persona_id = v_persona_id AND es_simulada = 1
            ))
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'VR-8: una fuente DEMO solo puede vincular entidades simuladas.';
        END IF;
    END IF;

    IF v_fuente_simulada = 0 AND (
        (v_cargo_id IS NOT NULL AND EXISTS (
            SELECT 1 FROM cargos
             WHERE cargo_id = v_cargo_id AND es_simulado = 1
        ))
        OR (v_persona_id IS NOT NULL AND EXISTS (
            SELECT 1 FROM personas
             WHERE persona_id = v_persona_id AND es_simulada = 1
        ))
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'VR-8: una fuente real no puede respaldar entidades simuladas.';
    END IF;

    IF p_crear_vinculo = 1 AND v_vinculo_id IS NULL THEN
        IF v_persona_id IS NULL OR p_es_vacante = 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'VR-6: el vinculo requiere persona y no puede apuntar a vacante.';
        END IF;

        SELECT MAX(vinculo_id)
          INTO v_vinculo_id
          FROM vinculos
         WHERE persona_id = v_persona_id
           AND organizacion_id = v_organizacion_efectiva
           AND cargo_id <=> v_cargo_id
           AND fuente_id = p_fuente_id;

        IF v_vinculo_id IS NULL THEN
            INSERT INTO vinculos (
                persona_id, organizacion_id, cargo_id, fuente_id
            ) VALUES (
                v_persona_id, v_organizacion_efectiva, v_cargo_id, p_fuente_id
            );
            SET v_vinculo_id = LAST_INSERT_ID();
        END IF;
    END IF;

    INSERT INTO afirmacion_extraccion (
        afirmacion_id, fuente_id, sujeto_tipo, texto_literal, idioma,
        traduccion_es, es_inferencia, es_vacante, es_simulada, cargo_id, persona_id,
        vinculo_id, clave_idempotencia
    ) VALUES (
        p_nueva_afirmacion_id, p_fuente_id, p_sujeto_tipo, p_texto_literal,
        p_idioma, p_traduccion_es, v_inferencia, p_es_vacante, v_fuente_simulada,
        v_cargo_id, v_persona_id, v_vinculo_id, v_clave_idempotencia
    );

    IF v_propietario_transaccion = 1 THEN
        COMMIT;
        SET v_transaccion = 0;
    END IF;
END//

DELIMITER ;

GRANT EXECUTE
    ON PROCEDURE preverix_db.registrar_version_afirmacion
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT, INSERT
    ON preverix_db.cargos
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT, INSERT
    ON preverix_db.personas
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT, INSERT
    ON preverix_db.vinculos
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT, INSERT
    ON preverix_db.afirmacion_extraccion
    TO 'preverix_version_definer'@'localhost';
GRANT SELECT, INSERT
    ON preverix_db.descartes_extraccion
    TO 'preverix_version_definer'@'localhost';
GRANT EXECUTE
    ON PROCEDURE preverix_db.registrar_descarte_extraccion
    TO 'preverix_version_definer'@'localhost';

CREATE ROLE 'preverix_app';
CREATE ROLE 'preverix_mcp_ro';

GRANT SELECT
    ON preverix_db.organizaciones TO 'preverix_app';
GRANT SELECT, INSERT
    ON preverix_db.fuentes TO 'preverix_app';
GRANT SELECT
    ON preverix_db.cargos TO 'preverix_app';
GRANT SELECT
    ON preverix_db.personas TO 'preverix_app';
GRANT SELECT
    ON preverix_db.vinculos TO 'preverix_app';
GRANT SELECT
    ON preverix_db.expedientes TO 'preverix_app';
GRANT UPDATE (
    cliente, pais, oferta, ruta, objetivo, profundidad, modo, formato_reporte
)
    ON preverix_db.expedientes TO 'preverix_app';
GRANT SELECT
    ON preverix_db.celdas_matriz TO 'preverix_app';
GRANT SELECT, INSERT
    ON preverix_db.acciones TO 'preverix_app';
GRANT SELECT, INSERT
    ON preverix_db.planes_r01 TO 'preverix_app';
GRANT SELECT
    ON preverix_db.rechazos_afirmacion TO 'preverix_app';
GRANT SELECT, INSERT
    ON preverix_db.historial_decisiones_expediente TO 'preverix_app';
GRANT SELECT
    ON preverix_db.afirmaciones TO 'preverix_app';
GRANT SELECT
    ON preverix_db.afirmacion_fuente TO 'preverix_app';
GRANT EXECUTE
    ON PROCEDURE preverix_db.registrar_version_afirmacion TO 'preverix_app';
GRANT SELECT
    ON preverix_db.afirmacion_extraccion TO 'preverix_app';
GRANT SELECT
    ON preverix_db.descartes_extraccion TO 'preverix_app';
GRANT EXECUTE
    ON PROCEDURE preverix_db.registrar_extraccion_verificada TO 'preverix_app';
GRANT EXECUTE
    ON PROCEDURE preverix_db.registrar_descarte_extraccion TO 'preverix_app';

GRANT SELECT (
    cargo_id, identificador_visible, es_simulado, es_vacante,
    titulo_original, idioma_titulo, traduccion_titulo,
    familia_funcional, nivel, fuente_id
)
    ON preverix_db.cargos TO 'preverix_mcp_ro';
GRANT SELECT (cargo_id, persona_id)
    ON preverix_db.vinculos TO 'preverix_mcp_ro';
GRANT SELECT (persona_id, identificador_visible, es_simulada, nombre)
    ON preverix_db.personas TO 'preverix_mcp_ro';
GRANT SELECT (
    afirmacion_id, organizacion_id, expediente_id, cargo_id, celda_matriz_id,
    sujeto, atributo, valor, estado_evidencia, estado_vigencia,
    es_historico, fecha_creacion, fuente_id
)
    ON preverix_db.afirmaciones TO 'preverix_mcp_ro';
GRANT SELECT (
    fuente_id, identificador_visible, tipo_fuente,
    clasificacion_evidencia, es_simulada,
    enlace_o_documento, fecha_consulta, fecha_dato
)
    ON preverix_db.fuentes TO 'preverix_mcp_ro';
GRANT SELECT (
    afirmacion_id, fuente_id, sujeto_tipo, texto_literal, idioma,
    traduccion_es, es_inferencia, es_vacante, es_simulada, cargo_id,
    persona_id, vinculo_id, clave_idempotencia, fecha_extraccion
)
    ON preverix_db.afirmacion_extraccion TO 'preverix_mcp_ro';
GRANT SELECT (organizacion_id, es_simulada)
    ON preverix_db.organizaciones TO 'preverix_mcp_ro';
GRANT SELECT (
    expediente_id, organizacion_id, cliente, oferta, ruta, objetivo
)
    ON preverix_db.expedientes TO 'preverix_mcp_ro';
GRANT SELECT (
    celda_matriz_id, expediente_id, familia, nivel,
    aplicable, prioridad, estado_investigacion
)
    ON preverix_db.celdas_matriz TO 'preverix_mcp_ro';
GRANT SELECT (accion_id, expediente_id, plan_r01_id, descripcion_paso, estado)
    ON preverix_db.acciones TO 'preverix_mcp_ro';
GRANT SELECT (plan_r01_id, expediente_id)
    ON preverix_db.planes_r01 TO 'preverix_mcp_ro';

-- Asignar el rol solo a la cuenta PHP; MariaDB combina privilegios, por lo que
-- esa cuenta no debe recibir DML por otros grants ni por roles adicionales.
