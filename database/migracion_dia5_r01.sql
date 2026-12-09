USE preverix_db;

-- Aplicar una sola vez sobre una instalación Día 4/5 ya existente.
-- Guarda el JSON y la fotografía de evidencias del plan aceptado, y enlaza
-- cada acción a su plan. No modifica ni elimina registros existentes.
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

ALTER TABLE acciones
    ADD COLUMN plan_r01_id INT UNSIGNED NULL AFTER expediente_id,
    ADD KEY idx_acciones_plan_r01_expediente (plan_r01_id, expediente_id),
    ADD CONSTRAINT fk_acciones_plan_r01_expediente
        FOREIGN KEY (plan_r01_id, expediente_id)
        REFERENCES planes_r01 (plan_r01_id, expediente_id)
        ON UPDATE RESTRICT ON DELETE RESTRICT;

-- La aplicación solo inserta planes aceptados y acciones pendientes.
-- El rol MCP conserva exclusivamente SELECT y no puede leer el JSON del plan.
GRANT SELECT, INSERT
    ON preverix_db.acciones TO 'preverix_app';
GRANT SELECT, INSERT
    ON preverix_db.planes_r01 TO 'preverix_app';
GRANT SELECT (accion_id, expediente_id, plan_r01_id, descripcion_paso, estado)
    ON preverix_db.acciones TO 'preverix_mcp_ro';
GRANT SELECT (plan_r01_id, expediente_id)
    ON preverix_db.planes_r01 TO 'preverix_mcp_ro';
