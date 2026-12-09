USE preverix_db;

-- Crea o completa solo el expediente DEMO dedicado a la demostración A2.
-- No crea afirmaciones, cargos, personas ni vínculos.
START TRANSACTION;

SET @a2_demo_organizacion_id := (
    SELECT organizacion_id
      FROM organizaciones
     WHERE identificador_visible = 'DEMO-ORG-DIA4'
       AND es_simulada = 1
     LIMIT 1
);

SET @a2_plantilla_expediente_id := (
    SELECT expediente.expediente_id
      FROM expedientes AS expediente
      JOIN organizaciones AS organizacion
        ON organizacion.organizacion_id = expediente.organizacion_id
     WHERE organizacion.es_simulada = 0
     ORDER BY expediente.expediente_id
     LIMIT 1
);

INSERT INTO expedientes (
    organizacion_id,
    cliente,
    pais,
    oferta,
    ruta,
    objetivo,
    profundidad,
    modo,
    formato_reporte
)
SELECT
    @a2_demo_organizacion_id,
    'PREVERIX - DEMO A2',
    'No aplica',
    'Datos DEMO sinteticos, no representan una oferta real.',
    'R00',
    'Demostrar el registro controlado de una afirmacion simulada y la auditoria de su matriz.',
    'Demostracion',
    'Desde cero',
    'HTML'
 WHERE @a2_demo_organizacion_id IS NOT NULL
   AND @a2_plantilla_expediente_id IS NOT NULL
   AND NOT EXISTS (
       SELECT 1
         FROM expedientes
        WHERE organizacion_id = @a2_demo_organizacion_id
          AND cliente = 'PREVERIX - DEMO A2'
          AND ruta = 'R00'
   );

SET @a2_demo_expediente_id := (
    SELECT expediente_id
      FROM expedientes
     WHERE organizacion_id = @a2_demo_organizacion_id
       AND cliente = 'PREVERIX - DEMO A2'
       AND ruta = 'R00'
     ORDER BY expediente_id
     LIMIT 1
);

INSERT INTO celdas_matriz (
    expediente_id,
    familia,
    nivel,
    aplicable,
    prioridad,
    estado_investigacion
)
SELECT
    @a2_demo_expediente_id,
    plantilla.familia,
    plantilla.nivel,
    plantilla.aplicable,
    plantilla.prioridad,
    'Pendiente'
  FROM celdas_matriz AS plantilla
 WHERE plantilla.expediente_id = @a2_plantilla_expediente_id
   AND @a2_demo_expediente_id IS NOT NULL
   AND NOT EXISTS (
       SELECT 1
         FROM celdas_matriz AS existente
        WHERE existente.expediente_id = @a2_demo_expediente_id
          AND existente.familia = plantilla.familia
          AND existente.nivel = plantilla.nivel
   );

COMMIT;
