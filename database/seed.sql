USE preverix_db;

-- Cargar una sola vez sobre las tablas vacias creadas por schema.sql.
-- No contiene DROP/ALTER ni cambios de restricciones.

INSERT INTO organizaciones (
    organizacion_id,
    identificador_visible,
    es_simulada,
    razon_social,
    nombre_comercial,
    alias_es,
    alias_en,
    dominio_oficial
) VALUES (
    1,
    NULL,
    0,
    'Minera Las Bambas S.A.',
    'Las Bambas',
    'Las Bambas',
    'Las Bambas',
    'www.lasbambas.com'
), (
    2,
    'DEMO-ORG-DIA4',
    1,
    'Organización demostrativa PREVERIX',
    NULL,
    NULL,
    NULL,
    NULL
);

-- Las fuentes 1, 2, 8 y 9 son oficiales de la organizacion objetivo.
-- MMG, MINEM y SENACE se clasifican como fuentes publicas de terceros.
INSERT INTO fuentes (
    fuente_id,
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
) VALUES
(
    1,
    NULL,
    'Oficial de la organización',
    'Oficial del cliente',
    0,
    'Título: Conociendo a Las Bambas. URL: https://www.lasbambas.com/seccion-acerca-de-las-bambas-conociendo-a-las-bambas',
    'Las Bambas',
    NULL,
    'Las Bambas',
    '2026-12-06',
    NULL
),
(
    2,
    NULL,
    'Oficial de la organización',
    'Oficial del cliente',
    0,
    'Título: Proveedores. URL: https://www.lasbambas.com/proveedores',
    'Las Bambas',
    NULL,
    'Las Bambas',
    '2026-12-06',
    NULL
),
-- Publicacion oficial de MMG, tercero respecto de Minera Las Bambas; por eso
-- se clasifica como fuente publica de terceros, no como fuente oficial del cliente.
(
    3,
    NULL,
    'Pública de terceros',
    'Tercero',
    0,
    'Título: Las Bambas. URL: https://www.mmg.com/operations/las-bambas/',
    'MMG Limited',
    NULL,
    'MMG Limited',
    '2026-12-06',
    NULL
),
(
    4,
    NULL,
    'Pública de terceros',
    'Tercero',
    0,
    'Título: Resolución Directoral N.° 0008-2019-MEM/DGM. URL: https://www.gob.pe/institucion/minem/normas-legales/284200-0008-2019-mem-dgm',
    'Ministerio de Energía y Minas del Perú',
    NULL,
    'Ministerio de Energía y Minas del Perú',
    '2026-12-06',
    '2019-01-10'
),
(
    5,
    'DEMO-F001',
    'Simulada',
    'Tercero',
    1,
    'Documento demostrativo ficticio: ficha sintética de cargos y escenarios comerciales. No es una publicación ni una fuente web real.',
    'PREVERIX - material de demostración',
    'Contenido sintético para pruebas',
    'PREVERIX-DEMO-F001',
    '2026-12-06',
    NULL
),
(
    6,
    'DEMO-F002',
    'Simulada',
    'Tercero',
    1,
    'Documento demostrativo ficticio: conjunto sintético de personas y vínculos. No es una publicación ni una fuente web real.',
    'PREVERIX - material de demostración',
    'Contenido sintético para pruebas',
    'PREVERIX-DEMO-F002',
    '2026-12-06',
    NULL
),
(
    7,
    'DEMO-F003',
    'Simulada',
    'Declaración del profesional',
    1,
    'Documento demostrativo ficticio: declaraciones y estados para pruebas. No es una publicación ni una fuente web real.',
    'Profesional ficticio de demostración DEMO-DECLARANTE-01',
    'Contenido sintético para pruebas',
    'PREVERIX-DEMO-F003',
    '2026-12-06',
    NULL
),
(
    8,
    NULL,
    'Oficial de la organización',
    'Oficial del cliente',
    0,
    'Título: Política de Cookies - Las Bambas. URL: https://www.lasbambas.com/politica-de-cookies. Fecha de entrada en vigor: 2020-08-20.',
    'Minera Las Bambas S.A.',
    'Política de Cookies',
    'Minera Las Bambas S.A.',
    '2026-12-06',
    '2020-08-20'
),
(
    9,
    NULL,
    'Oficial de la organización',
    'Oficial del cliente',
    0,
    'Título: Procedimiento para contratación de bienes y servicios locales. URL: https://www.lasbambas.com/userfiles/cms/pagina/documento/anexo1-procedimiento-empresarios-proveedores-locales.pdf',
    'Minera Las Bambas S.A. - Gerencia de Desarrollo Social',
    'Procedimiento para contratación de bienes y servicios locales',
    'Minera Las Bambas S.A.',
    '2026-12-06',
    NULL
),
(
    10,
    NULL,
    'Pública de terceros',
    'Tercero',
    0,
    'Título: Senace dio conformidad ITS de la cuarta Modificación del EIA-d de la Unidad Minera Bambas. URL: https://www.gob.pe/institucion/senace/noticias/1199556-senace-dio-conformidad-its-de-la-cuarta-modificacion-del-eia-d-de-la-unidad-minera-bambas',
    'Servicio Nacional de Certificación Ambiental para las Inversiones Sostenibles (SENACE)',
    'Nota de prensa',
    'SENACE',
    '2026-12-06',
    '2025-06-30'
);

INSERT INTO expedientes (
    expediente_id,
    organizacion_id,
    cliente,
    pais,
    oferta,
    ruta,
    objetivo,
    profundidad,
    modo,
    formato_reporte
) VALUES (
    1,
    1,
    'Minera Las Bambas',
    'Perú',
    'Rejillas, plataformas y tuberías de plástico reforzado con fibra de vidrio (FRP/PRFV).',
    'R00',
    'R00: identificar un cargo o canal pertinente con evidencia. R01: recibir una primera solicitud de cotización por vía oficial. Los hitos son independientes; no se registra una RFQ recibida.',
    'Estándar',
    'Desde cero',
    'PDF'
);

INSERT INTO celdas_matriz (
    celda_matriz_id,
    expediente_id,
    familia,
    nivel,
    aplicable,
    prioridad,
    estado_investigacion
) VALUES
(1, 1, 'Cadena de suministro', 'Gerencia', 1, 'Alta', 'Pendiente'),
(2, 1, 'Cadena de suministro', 'Jefatura / superint.', 1, 'Media', 'Pendiente'),
(3, 1, 'Cadena de suministro', 'Profesional', 1, 'Baja', 'Pendiente'),
(4, 1, 'Compras de bienes', 'Gerencia', 1, 'Media', 'Pendiente'),
(5, 1, 'Compras de bienes', 'Jefatura / superint.', 1, 'Alta', 'Pendiente'),
(6, 1, 'Compras de bienes', 'Profesional', 1, 'Alta', 'Pendiente'),
(7, 1, 'Materiales y almacenes', 'Gerencia', 1, 'Baja', 'Pendiente'),
(8, 1, 'Materiales y almacenes', 'Jefatura / superint.', 1, 'Media', 'Pendiente'),
(9, 1, 'Materiales y almacenes', 'Profesional', 1, 'Media', 'Pendiente');

INSERT INTO cargos (
    cargo_id,
    identificador_visible,
    es_simulado,
    titulo_original,
    idioma_titulo,
    traduccion_titulo,
    familia_funcional,
    nivel,
    fuente_id
) VALUES
(1, 'DEMO-C001', 1, 'Gerente de cadena de suministro', 'es', NULL, 'Cadena de suministro', 'Gerencia', 5),
(2, 'DEMO-C002', 1, 'Jefe de logística', 'es', NULL, 'Cadena de suministro', 'Jefatura / superint.', 5),
(3, 'DEMO-C003', 1, 'Supply Chain Analyst', 'en', 'Analista de cadena de suministro', 'Cadena de suministro', 'Profesional', 5),
(4, 'DEMO-C004', 1, 'Gerente de compras', 'es', NULL, 'Compras de bienes', 'Gerencia', 5),
(5, 'DEMO-C005', 1, 'Jefe de adquisiciones', 'es', NULL, 'Compras de bienes', 'Jefatura / superint.', 5),
(6, 'DEMO-C006', 1, 'Procurement Specialist', 'en', 'Especialista de adquisiciones', 'Compras de bienes', 'Profesional', 5),
(7, 'DEMO-C007', 1, 'Gerente de materiales', 'es', NULL, 'Materiales y almacenes', 'Gerencia', 5),
(8, 'DEMO-C008', 1, 'Jefe de almacén', 'es', NULL, 'Materiales y almacenes', 'Jefatura / superint.', 5),
(9, 'DEMO-C009', 1, 'Analista de inventarios', 'es', NULL, 'Materiales y almacenes', 'Profesional', 5),
(10, 'DEMO-C010', 1, 'Especialista de contratos', 'es', NULL, 'Compras de bienes', 'Profesional', 5);

INSERT INTO personas (
    persona_id,
    identificador_visible,
    nombre,
    es_simulada,
    fuente_id
) VALUES
(1, 'DEMO-P001', 'Persona ficticia de demostración 001', 1, 6),
(2, 'DEMO-P002', 'Persona ficticia de demostración 002', 1, 6),
(3, 'DEMO-P003', 'Persona ficticia de demostración 003', 1, 6),
(4, 'DEMO-P004', 'Persona ficticia de demostración 004', 1, 6),
(5, 'DEMO-P005', 'Persona ficticia de demostración 005', 1, 6),
(6, 'DEMO-P006', 'Persona ficticia de demostración 006', 1, 6),
(7, 'DEMO-P007', 'Persona ficticia de demostración 007', 1, 6),
(8, 'DEMO-P008', 'Persona ficticia de demostración 008', 1, 6);

-- Los ocho vínculos son relaciones sintéticas del conjunto de demostración;
-- no afirman que estas personas ficticias trabajen para Minera Las Bambas.
INSERT INTO vinculos (
    vinculo_id,
    persona_id,
    organizacion_id,
    cargo_id,
    fecha_inicio,
    fecha_fin,
    fuente_id
) VALUES
(1, 1, 2, 1, NULL, NULL, 6),
(2, 2, 2, 2, NULL, NULL, 6),
(3, 3, 2, 3, NULL, NULL, 6),
(4, 4, 2, 4, NULL, NULL, 6),
(5, 5, 2, 5, NULL, NULL, 6),
(6, 6, 2, 6, NULL, NULL, 6),
(7, 7, 2, NULL, NULL, NULL, 6),
(8, 8, 2, NULL, NULL, NULL, 6);

-- Cada asociacion describe solo la revision de independencia indicada.
SET @seed_fuente_1 = '[{"fuente_id":1,"resultado_revision_independencia":"No aplica","motivo_revision_independencia":"Una sola fuente asociada; no se afirma corroboracion independiente."}]';
SET @seed_fuente_2 = '[{"fuente_id":2,"resultado_revision_independencia":"No aplica","motivo_revision_independencia":"Una sola fuente asociada; no se afirma corroboracion independiente."}]';
SET @seed_fuente_3 = '[{"fuente_id":3,"resultado_revision_independencia":"No aplica","motivo_revision_independencia":"Una sola fuente asociada; no se afirma corroboracion independiente."}]';
SET @seed_fuente_5 = '[{"fuente_id":5,"resultado_revision_independencia":"No aplica","motivo_revision_independencia":"Fuente de demostracion; no se afirma independencia entre fuentes."}]';
SET @seed_fuente_6 = '[{"fuente_id":6,"resultado_revision_independencia":"No aplica","motivo_revision_independencia":"Fuente de demostracion; no se afirma independencia entre fuentes."}]';
SET @seed_fuente_7 = '[{"fuente_id":7,"resultado_revision_independencia":"No aplica","motivo_revision_independencia":"Fuente de demostracion; no se afirma independencia entre fuentes."}]';
SET @seed_fuente_8 = '[{"fuente_id":8,"resultado_revision_independencia":"No aplica","motivo_revision_independencia":"Fuente oficial utilizada para la denominacion legal y el RUC."}]';
SET @seed_fuente_9 = '[{"fuente_id":9,"resultado_revision_independencia":"No aplica","motivo_revision_independencia":"Fuente oficial utilizada para las afirmaciones expresamente contenidas en el procedimiento."}]';
SET @seed_fuente_10 = '[{"fuente_id":10,"resultado_revision_independencia":"No aplica","motivo_revision_independencia":"Fuente publica de terceros; se usa para los datos publicados por SENACE."}]';
SET @seed_fuentes_cotabambas_grau = '[{"fuente_id":1,"resultado_revision_independencia":"Independiente","motivo_revision_independencia":"Publicacion corporativa de Las Bambas comparada con la nota oficial de evaluacion ambiental publicada por SENACE; son documentos de origen institucional separado, no republicaciones. La corroboracion se limita a la ubicacion geografica."},{"fuente_id":4,"resultado_revision_independencia":"No determinada","motivo_revision_independencia":"La resolucion MINEM respalda las provincias y el departamento, pero no se usa para afirmar independencia de la fuente corporativa."},{"fuente_id":10,"resultado_revision_independencia":"Independiente","motivo_revision_independencia":"Nota oficial de SENACE sobre la conformidad de un ITS evaluado por la autoridad; documento regulatorio distinto y no republicacion de la pagina corporativa. Se limita al dato geografico coincidente."}]';

-- Afirmaciones reales respaldadas por las fuentes corporativas y publicas.
-- Las fechas de dato no suministradas permanecen NULL en fuentes.
CALL registrar_version_afirmacion(
    1, 1, 1, NULL, NULL, NULL,
    'Unidad Minera Las Bambas',
    'Ubicación geográfica',
    'Apurímac, Perú, según la publicación corporativa consultada.',
    'Confirmado por el cliente',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_1,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 1, NULL, NULL, NULL,
    'Unidad Minera Las Bambas',
    'Provincias y departamento',
    'Provincias de Cotabambas y Grau, departamento de Apurímac, Perú.',
    'Corroborado por fuentes independientes',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuentes_cotabambas_grau,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 1, NULL, NULL, NULL,
    'Unidad Minera Las Bambas',
    'Yacimientos mencionados',
    'Ferrobamba, Chalcobamba y Sulfobamba.',
    'Confirmado por el cliente',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_1,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 2, NULL, NULL, NULL,
    'Sección Proveedores de Las Bambas',
    'Registro de proveedores',
    'La página consultada contiene una sección de registro de proveedores.',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_2,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 2, NULL, NULL, NULL,
    'Sección Proveedores de Las Bambas',
    'Entrega de bienes y servicios',
    'La página consultada presenta instrucciones para la entrega de bienes y servicios.',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_2,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 2, NULL, NULL, NULL,
    'Sección Proveedores de Las Bambas',
    'Código de conducta',
    'La página consultada presenta un código de conducta para proveedores.',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_2,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 8, NULL, NULL, NULL,
    'Minera Las Bambas S.A.',
    'Razón social',
    'Minera Las Bambas S.A.',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_8,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 8, NULL, NULL, NULL,
    'Minera Las Bambas S.A.',
    'RUC',
    '20538428524',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_8,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 9, NULL, NULL, NULL,
    'Contratación de bienes y servicios locales',
    'Procedimiento documentado',
    'Minera Las Bambas S.A. cuenta con un procedimiento documentado para la contratación de bienes y servicios locales.',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_9,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 9, NULL, NULL, NULL,
    'Contratación de bienes y servicios locales',
    'Etapas del procedimiento',
    'El procedimiento contempla la solicitud de requerimientos, recepción y evaluación de propuestas técnicas y económicas.',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_9,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 9, NULL, NULL, NULL,
    'Contratación de bienes y servicios locales',
    'Áreas participantes',
    'La Gerencia de Desarrollo Social y la Gerencia de Relaciones Comunitarias participan en la atención de solicitudes y evaluación de proveedores locales.',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_9,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 9, NULL, NULL, NULL,
    'Contratación de bienes y servicios locales',
    'Seguimiento de proveedores',
    'El procedimiento contempla el seguimiento y monitoreo del desempeño de proveedores locales.',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_9,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 3, NULL, NULL, NULL,
    'Operación Las Bambas',
    'Operador indicado por MMG',
    'MMG Limited indica que opera Las Bambas.',
    'Reportado por tercero',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_3,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 3, NULL, NULL, NULL,
    'Operación Las Bambas',
    'Inicio de producción comercial',
    'La fuente de MMG indica que la producción comercial comenzó en 2016.',
    'Reportado por tercero',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_3,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    1, 1, 3, NULL, NULL, NULL,
    'Operación Las Bambas',
    'Tipo de mina y mineral',
    'La fuente de MMG la describe como una mina de cobre a cielo abierto.',
    'Reportado por tercero',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_3,
    @seed_afirmacion_id
);

-- Registros siguientes: datos de demostracion, sin atribucion factual a Las Bambas.
-- Usan la organizacion DEMO y no el expediente ni las celdas del cliente real.
CALL registrar_version_afirmacion(
    2, NULL, 7, NULL, NULL, NULL,
    'DEMO-DECLARANTE-01',
    'Declaración profesional de demostración',
    'Declaración ficticia para probar el estado; no atribuida al proveedor real ni a Las Bambas.',
    'Declarado por el profesional',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_7,
    @seed_afirmacion_id
);

-- Esta primera fila se corrige en la siguiente llamada; el procedimiento
-- marcara esta version Historico y conservara sus datos originales.
CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 1, NULL,
    'DEMO-C001',
    'Prioridad hipotética para revisión',
    'Media; valor inicial de demostración, no confirma un cargo de Las Bambas.',
    'Sugerido por PREVERIX',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_version_inicial_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, @seed_version_inicial_id, 1, NULL,
    'DEMO-C001',
    'Prioridad hipotética para revisión',
    'Alta según la celda Cadena de suministro × Gerencia del D0; sigue siendo una hipótesis demostrativa, no un cargo confirmado.',
    'Sugerido por PREVERIX',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    'Corrección del valor demostrativo para alinearlo con la prioridad Alta de la celda correspondiente del D0.',
    @seed_fuente_5,
    @seed_version_nueva_id
);

CALL registrar_version_afirmacion(
    2, NULL, 6, NULL, NULL, NULL,
    'DEMO-P007',
    'Asignación de cargo en el conjunto demostrativo',
    'No hay cargo asignado en este conjunto de prueba; la ausencia no afirma inexistencia de un cargo real.',
    'Pendiente o en conflicto',
    'Vigencia pendiente',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_6,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 1, NULL,
    'DEMO-C001',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 2, NULL,
    'DEMO-C002',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 3, NULL,
    'DEMO-C003',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 4, NULL,
    'DEMO-C004',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 5, NULL,
    'DEMO-C005',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 6, NULL,
    'DEMO-C006',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 7, NULL,
    'DEMO-C007',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 8, NULL,
    'DEMO-C008',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 9, NULL,
    'DEMO-C009',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 5, NULL, 10, NULL,
    'DEMO-C010',
    'Título original de registro simulado',
    'Caso de validación simulada; no hubo validación humana real. Cargo propuesto para demostración; no confirma estructura de Las Bambas.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_5,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 6, NULL, NULL, NULL,
    'DEMO-P007',
    'Cargo conocido en el conjunto demostrativo',
    'Caso de validación simulada; no hubo validación humana real. Sin cargo conocido asignado en estos datos de prueba; no afirma inexistencia de un cargo real.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_6,
    @seed_afirmacion_id
);

CALL registrar_version_afirmacion(
    2, NULL, 6, NULL, NULL, NULL,
    'DEMO-P008',
    'Cargo conocido en el conjunto demostrativo',
    'Caso de validación simulada; no hubo validación humana real. Sin cargo conocido asignado en estos datos de prueba; no afirma inexistencia de un cargo real.',
    'Validado por el usuario',
    'Vigente con evidencia',
    CURRENT_TIMESTAMP,
    NULL,
    @seed_fuente_6,
    @seed_afirmacion_id
);

-- La afirmacion geografica usa Las Bambas y SENACE para la corroboracion
-- independiente; la resolucion MINEM queda asociada, pero no se cuenta como
-- origen independiente en esta decision.
INSERT INTO acciones (
    accion_id,
    expediente_id,
    descripcion_paso,
    responsable,
    fecha,
    canal,
    estado
) VALUES
(1, 1, 'Preparar el registro de proveedor en el canal oficial; no se ha enviado ninguna solicitud.', NULL, NULL, NULL, 'Pendiente'),
(2, 1, 'Identificar y validar la categoría de proveedor aplicable antes de cualquier gestión.', NULL, NULL, NULL, 'Pendiente'),
(3, 1, 'Investigar con evidencia un cargo o canal pertinente para la oferta.', NULL, NULL, NULL, 'Pendiente'),
(4, 1, 'Preparar una presentación del proveedor y de los productos FRP/PRFV para una eventual revisión.', NULL, NULL, NULL, 'Pendiente'),
(5, 1, 'Revisar los requisitos de evaluación que se verifiquen en fuentes autorizadas.', NULL, NULL, NULL, 'Pendiente'),
(6, 1, 'Preparar el seguimiento para una eventual solicitud de cotización oficial; no se afirma que exista una RFQ.', NULL, NULL, NULL, 'Pendiente');

-- Verificacion propuesta (ejecutar aparte, no forma parte de este seed):
-- Preimportacion: genera COUNT(*) exactos para todas las tablas base.
-- Ejecutar la consulta generada y confirmar que las catorce tablas devuelven 0.
-- SELECT CONCAT('SELECT ''', TABLE_NAME, ''' AS tabla, COUNT(*) AS filas FROM `preverix_db`.`', TABLE_NAME, '`;') AS consulta
-- FROM information_schema.TABLES
-- WHERE TABLE_SCHEMA = 'preverix_db' AND TABLE_TYPE = 'BASE TABLE'
-- ORDER BY TABLE_NAME;
-- SELECT COUNT(*) FROM organizaciones;
-- SELECT tipo_fuente, COUNT(*) FROM fuentes GROUP BY tipo_fuente;
-- SELECT COUNT(*) FROM cargos;
-- SELECT COUNT(*) FROM personas WHERE es_simulada = 1 AND identificador_visible LIKE 'DEMO-%';
-- SELECT COUNT(*) FROM vinculos;
-- SELECT COUNT(*) FROM afirmaciones;
-- SELECT estado_evidencia, COUNT(*) FROM afirmaciones GROUP BY estado_evidencia;
-- SELECT estado_vigencia, COUNT(*) FROM afirmaciones GROUP BY estado_vigencia;
-- SELECT COUNT(*) FROM celdas_matriz;
-- SELECT COUNT(*) FROM expedientes;
-- SELECT estado, COUNT(*) FROM acciones GROUP BY estado;
-- SELECT afirmacion_id, afirmacion_anterior_id, version, estado_evidencia,
--        estado_vigencia, es_historico, motivo_correccion
-- FROM afirmaciones WHERE sujeto = 'DEMO-C001'
--   AND atributo = 'Prioridad hipotética para revisión' ORDER BY version;
