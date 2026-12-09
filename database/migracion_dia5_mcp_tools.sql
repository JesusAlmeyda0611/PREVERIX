USE preverix_db;

-- Extiende preverix_mcp_ro únicamente con columnas SELECT para las herramientas
-- ver_vacios y ver_expediente. Reejecutable; no concede permisos de escritura.
GRANT SELECT (
    cargo_id, identificador_visible, es_simulado, es_vacante,
    titulo_original, idioma_titulo, traduccion_titulo,
    familia_funcional, nivel, fuente_id
)
    ON preverix_db.cargos TO 'preverix_mcp_ro';
GRANT SELECT (
    afirmacion_id, organizacion_id, expediente_id, cargo_id,
    celda_matriz_id, sujeto, atributo, valor, estado_evidencia,
    estado_vigencia, es_historico, fecha_creacion, fuente_id
)
    ON preverix_db.afirmaciones TO 'preverix_mcp_ro';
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
GRANT SELECT (accion_id, expediente_id, descripcion_paso, estado)
    ON preverix_db.acciones TO 'preverix_mcp_ro';
