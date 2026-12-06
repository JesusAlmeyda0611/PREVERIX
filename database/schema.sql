CREATE DATABASE IF NOT EXISTS preverix_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE preverix_db;

CREATE TABLE organizaciones (
    organizacion_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    razon_social VARCHAR(255) NOT NULL,
    nombre_comercial VARCHAR(255) NULL,
    alias_es VARCHAR(255) NULL,
    alias_en VARCHAR(255) NULL,
    dominio_oficial VARCHAR(255) NULL,
    PRIMARY KEY (organizacion_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fuentes (
    fuente_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identificador_visible VARCHAR(100) NULL,
    tipo_fuente ENUM(
        'Oficial de la organización',
        'Pública de terceros',
        'Simulada'
    ) NOT NULL,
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
    titulo_original VARCHAR(255) NOT NULL,
    idioma_titulo VARCHAR(20) NOT NULL,
    traduccion_titulo VARCHAR(255) NULL,
    familia_funcional VARCHAR(255) NOT NULL,
    nivel VARCHAR(100) NOT NULL,
    fuente_id INT UNSIGNED NULL,
    PRIMARY KEY (cargo_id),
    UNIQUE KEY uq_cargos_identificador_visible (identificador_visible),
    KEY idx_cargos_fuente_id (fuente_id),
    CONSTRAINT fk_cargos_fuentes
        FOREIGN KEY (fuente_id) REFERENCES fuentes (fuente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT chk_cargos_es_simulado CHECK (es_simulado IN (0, 1)),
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
    CONSTRAINT fk_acciones_expedientes
        FOREIGN KEY (expediente_id) REFERENCES expedientes (expediente_id)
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

-- Definer dedicado, bloqueado para conexiones; el importador requiere privilegios
-- administrativos para crear la cuenta, conceder privilegios y fijar el DEFINER.
CREATE USER IF NOT EXISTS 'preverix_version_definer'@'localhost' ACCOUNT LOCK;
ALTER USER 'preverix_version_definer'@'localhost' ACCOUNT LOCK;
REVOKE ALL PRIVILEGES, GRANT OPTION
    FROM 'preverix_version_definer'@'localhost';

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
GRANT TRIGGER
    ON preverix_db.fuentes
    TO 'preverix_version_definer'@'localhost';
GRANT TRIGGER
    ON preverix_db.cargos
    TO 'preverix_version_definer'@'localhost';
GRANT TRIGGER
    ON preverix_db.personas
    TO 'preverix_version_definer'@'localhost';

DELIMITER //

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

DELIMITER ;

GRANT EXECUTE
    ON PROCEDURE preverix_db.registrar_version_afirmacion
    TO 'preverix_version_definer'@'localhost';

CREATE ROLE IF NOT EXISTS 'preverix_app';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'preverix_app';

GRANT SELECT, INSERT, UPDATE, DELETE
    ON preverix_db.organizaciones TO 'preverix_app';
GRANT SELECT, INSERT
    ON preverix_db.fuentes TO 'preverix_app';
GRANT SELECT, INSERT, UPDATE, DELETE
    ON preverix_db.cargos TO 'preverix_app';
GRANT SELECT, INSERT, UPDATE, DELETE
    ON preverix_db.personas TO 'preverix_app';
GRANT SELECT, INSERT, UPDATE, DELETE
    ON preverix_db.vinculos TO 'preverix_app';
GRANT SELECT, INSERT, UPDATE, DELETE
    ON preverix_db.expedientes TO 'preverix_app';
GRANT SELECT, INSERT, UPDATE, DELETE
    ON preverix_db.celdas_matriz TO 'preverix_app';
GRANT SELECT, INSERT, UPDATE, DELETE
    ON preverix_db.acciones TO 'preverix_app';
GRANT SELECT, INSERT
    ON preverix_db.rechazos_afirmacion TO 'preverix_app';
GRANT SELECT, INSERT
    ON preverix_db.historial_decisiones_expediente TO 'preverix_app';
GRANT SELECT
    ON preverix_db.afirmaciones TO 'preverix_app';
GRANT SELECT
    ON preverix_db.afirmacion_fuente TO 'preverix_app';
GRANT EXECUTE
    ON PROCEDURE preverix_db.registrar_version_afirmacion TO 'preverix_app';

-- Asignar el rol solo a la cuenta PHP; MariaDB combina privilegios, por lo que
-- esa cuenta no debe recibir DML por otros grants ni por roles adicionales.
