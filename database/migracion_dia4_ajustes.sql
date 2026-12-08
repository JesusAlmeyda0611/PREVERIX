-- Ajustes Día 4: admite familia/nivel no consignados, serializa por fuente y restringe los roles.
-- Ejecutar una sola vez sobre la base existente del Día 4, tras respaldo verificado.
-- No modifica filas existentes ni reemplaza schema.sql, seed.sql o migracion_dia4.sql.

ALTER TABLE cargos
    MODIFY COLUMN familia_funcional VARCHAR(255) NULL,
    MODIFY COLUMN nivel VARCHAR(100) NULL;

DELIMITER //
CREATE OR REPLACE DEFINER = 'preverix_version_definer'@'localhost'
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
COMMENT 'preverix_extraction_nullable_v1'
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

    START TRANSACTION;
    SET v_transaccion = 1;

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
        COMMIT;
        SET v_transaccion = 0;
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
            COMMIT;
            SET v_transaccion = 0;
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
        COMMIT;
        SET v_transaccion = 0;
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
        COMMIT;
        SET v_transaccion = 0;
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
        COMMIT;
        SET v_transaccion = 0;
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

            COMMIT;
            SET v_transaccion = 0;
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

    COMMIT;
    SET v_transaccion = 0;
END//
DELIMITER ;

REVOKE INSERT
    ON preverix_db.organizaciones FROM 'preverix_version_definer'@'localhost';

REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.organizaciones FROM 'preverix_app';
REVOKE UPDATE, DELETE
    ON preverix_db.fuentes FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.cargos FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.personas FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.vinculos FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.expedientes FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.celdas_matriz FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.acciones FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.rechazos_afirmacion FROM 'preverix_app';
REVOKE UPDATE, DELETE
    ON preverix_db.historial_decisiones_expediente FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.afirmaciones FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.afirmacion_fuente FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.afirmacion_extraccion FROM 'preverix_app';
REVOKE INSERT, UPDATE, DELETE
    ON preverix_db.descartes_extraccion FROM 'preverix_app';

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
GRANT SELECT
    ON preverix_db.acciones TO 'preverix_app';
GRANT SELECT
    ON preverix_db.rechazos_afirmacion TO 'preverix_app';
GRANT SELECT, INSERT
    ON preverix_db.historial_decisiones_expediente TO 'preverix_app';
GRANT SELECT
    ON preverix_db.afirmaciones TO 'preverix_app';
GRANT SELECT
    ON preverix_db.afirmacion_fuente TO 'preverix_app';
GRANT SELECT
    ON preverix_db.afirmacion_extraccion TO 'preverix_app';
GRANT SELECT
    ON preverix_db.descartes_extraccion TO 'preverix_app';

GRANT EXECUTE
    ON PROCEDURE preverix_db.registrar_extraccion_verificada
    TO 'preverix_version_definer'@'localhost';
GRANT EXECUTE
    ON PROCEDURE preverix_db.registrar_extraccion_verificada
    TO 'preverix_app';
