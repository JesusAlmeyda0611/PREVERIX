from __future__ import annotations

import os
from datetime import date, datetime
from pathlib import Path
from typing import Any

import pymysql
from dotenv import load_dotenv
from mcp.server.fastmcp import FastMCP
from pymysql.cursors import DictCursor


ROOT = Path(__file__).resolve().parents[1]
load_dotenv(ROOT / ".env", override=False)

mcp = FastMCP("PREVERIX de solo lectura")


def _database_settings() -> dict[str, Any]:
    user = os.getenv("PREVERIX_MCP_DB_USER", "")
    password = os.getenv("PREVERIX_MCP_DB_PASSWORD", "")
    host = os.getenv("PREVERIX_MCP_DB_HOST", "127.0.0.1")
    port = int(os.getenv("PREVERIX_MCP_DB_PORT", "3307"))
    database = os.getenv("PREVERIX_MCP_DB_NAME", "preverix_db")
    if user.lower() == "root" or user != "preverix_mcp":
        raise RuntimeError("Configura la cuenta dedicada PREVERIX_MCP_DB_USER=preverix_mcp.")
    if not password or password.startswith("replace_with_"):
        raise RuntimeError("Configura la contraseña local de la cuenta MCP en .env.")
    if host not in {"127.0.0.1", "localhost"} or port != 3307 or database != "preverix_db":
        raise RuntimeError("La conexión MCP debe apuntar a preverix_db en el MariaDB local del proyecto.")

    return {
        "host": host,
        "port": port,
        "database": database,
        "user": user,
        "password": password,
        "charset": "utf8mb4",
        "cursorclass": DictCursor,
        "connect_timeout": 5,
        "read_timeout": 10,
        "write_timeout": 5,
        "autocommit": False,
    }


def _read_rows(query: str, parameters: tuple[Any, ...]) -> list[dict[str, Any]]:
    try:
        connection = pymysql.connect(**_database_settings())
    except pymysql.MySQLError as error:
        raise RuntimeError(
            f"No se pudo conectar con MariaDB para consultas MCP (código {error.args[0]})."
        ) from error

    try:
        with connection.cursor() as cursor:
            cursor.execute("SELECT CURRENT_ROLE() AS active_role")
            active_role_row = cursor.fetchone()
            active_role = str((active_role_row or {}).get("active_role", ""))
            active_role = active_role.replace("`", "").replace("'", "").split("@", 1)[0].strip()
            if active_role != "preverix_mcp_ro":
                raise RuntimeError("La cuenta MCP no tiene activo el rol exclusivo preverix_mcp_ro.")
            cursor.execute(query, parameters)
            rows = cursor.fetchall()
        return [
            {
                key: value.isoformat() if isinstance(value, (date, datetime)) else value
                for key, value in row.items()
            }
            for row in rows
        ]
    except pymysql.MySQLError as error:
        raise RuntimeError(
            f"La consulta MCP no pudo completarse (código {error.args[0]})."
        ) from error
    finally:
        connection.close()


_CLOSURE_MESSAGE = (
    "Sin vacíos detectados en las fuentes registradas; "
    "esto no prueba que no existan otros cargos"
)
_GAP_STATES = {"Sin evidencia", "Solo sugerida", "Evidencia parcial"}
_SUGGESTED_STATES = {"Sugerido por PREVERIX", "Pendiente o en conflicto"}
_CUSTOMER_STATES = {
    "Confirmado por el cliente",
    "Corroborado por fuentes independientes",
}
_CORRECTIVE_QUERIES = {
    ("Cadena de suministro", "Gerencia"): (
        '"Minera Las Bambas" gerencia cadena de suministro',
        '"Las Bambas" supply chain manager',
    ),
    ("Compras de bienes", "Jefatura / superint."): (
        '"Minera Las Bambas" jefe compras de bienes',
        '"Las Bambas" procurement head goods',
    ),
    ("Compras de bienes", "Profesional"): (
        '"Minera Las Bambas" comprador de materiales industriales',
        '"Las Bambas" industrial materials buyer',
    ),
}


def _validate_expediente_id(expediente_id: int) -> int:
    if isinstance(expediente_id, bool) or not isinstance(expediente_id, int) or expediente_id < 1:
        raise ValueError("Ingresa un expediente_id entero positivo.")
    return expediente_id


def _classify_coverage(applicable: bool, assertions: list[dict[str, Any]]) -> str:
    if not applicable:
        return "No aplica"
    if not assertions:
        return "Sin evidencia"

    if any(
        assertion["estado_evidencia"] in _CUSTOMER_STATES
        and assertion["estado_vigencia"] == "Vigente con evidencia"
        for assertion in assertions
    ):
        return "Con evidencia del cliente"
    if any(
        assertion["estado_evidencia"]
        in {"Declarado por el profesional", "Reportado por tercero"}
        for assertion in assertions
    ):
        return "Evidencia parcial"
    if any(assertion["estado_evidencia"] not in _SUGGESTED_STATES for assertion in assertions):
        return "Evidencia parcial"
    return "Solo sugerida"


def _corrective_task(family: str, level: str) -> str:
    queries = _CORRECTIVE_QUERIES.get((family, level))
    if queries is not None:
        return (
            "Consultar fuentes oficiales públicas del cliente con las consultas previstas en el D0: "
            f"ES «{queries[0]}»; EN «{queries[1]}». "
            "Registrar un cargo solo si la fuente respalda el título y su asociación con la celda; "
            "no usar perfiles personales."
        )

    return (
        f"Revisar fuentes oficiales públicas del cliente para la familia «{family}» "
        f"y el nivel «{level}». El D0 no define consultas específicas para esta celda; "
        "no inventar términos de búsqueda ni cargos y no usar perfiles personales."
    )


def _gap_reason(coverage: str, assertions: list[dict[str, Any]]) -> str:
    if coverage == "Sin evidencia":
        return (
            "No hay afirmaciones no históricas asociadas explícitamente a un cargo de esta "
            "familia y nivel en las fuentes del expediente."
        )
    if coverage == "Solo sugerida":
        return (
            "Las afirmaciones asociadas son solo sugerencias o están pendientes/en conflicto; "
            "no acreditan el cargo como evidencia verificada."
        )
    if coverage == "Evidencia parcial":
        if any(
            assertion["estado_evidencia"]
            in {"Declarado por el profesional", "Reportado por tercero"}
            for assertion in assertions
        ):
            return (
                "Hay afirmaciones declaradas o reportadas por terceros, pero ninguna está "
                "confirmada por el cliente."
            )
        return (
            "Hay afirmaciones asociadas, pero sus estados o vigencia no acreditan evidencia "
            "confirmada por el cliente."
        )
    return ""


def _validate_matrix(cells: list[dict[str, Any]]) -> dict[int, dict[str, Any]]:
    if len(cells) != 9:
        raise RuntimeError(
            "El expediente debe tener exactamente las nueve celdas de la matriz 3 × 3."
        )

    cell_by_id: dict[int, dict[str, Any]] = {}
    combinations: set[tuple[str, str]] = set()
    families: set[str] = set()
    levels: set[str] = set()
    for cell in cells:
        cell_id = int(cell["celda_matriz_id"])
        family = str(cell["familia"])
        level = str(cell["nivel"])
        combination = (family, level)
        if cell_id in cell_by_id or combination in combinations:
            raise RuntimeError("La matriz contiene identificadores o combinaciones duplicadas.")
        cell_by_id[cell_id] = cell
        combinations.add(combination)
        families.add(family)
        levels.add(level)

    if len(families) != 3 or len(levels) != 3 or len(combinations) != 9:
        raise RuntimeError("La matriz del expediente no forma una estructura de 3 × 3.")
    return cell_by_id


def _matches_nature(assertion: dict[str, Any], organization_is_simulated: int) -> bool:
    for field in (
        "fuente_es_simulada",
        "extraccion_es_simulada",
        "cargo_es_simulado",
        "cargo_fuente_es_simulada",
    ):
        value = assertion.get(field)
        if value is not None and int(value) != organization_is_simulated:
            return False
    return True


def _build_audit_result(
    expedition: dict[str, Any],
    cells: list[dict[str, Any]],
    assertions: list[dict[str, Any]],
) -> dict[str, Any]:
    organization_id = int(expedition["organizacion_id"])
    organization_is_simulated = int(expedition["es_simulada"])
    if organization_is_simulated not in (0, 1):
        raise RuntimeError("La naturaleza de la organización del expediente no es válida.")
    cell_by_id = _validate_matrix(cells)

    cell_assertions: dict[int, list[dict[str, Any]]] = {}
    inconsistent_assertions = 0
    for assertion in assertions:
        if (
            int(assertion["es_historico"]) == 1
            or assertion["estado_vigencia"] == "Histórico"
        ):
            continue

        cell_id = int(assertion["celda_matriz_id"])
        if cell_id not in cell_by_id:
            inconsistent_assertions += 1
            continue

        extraction_cargo_id = assertion["extraccion_cargo_id"]
        extraction_cargo_id = (
            None if extraction_cargo_id is None else int(extraction_cargo_id)
        )
        assertion_cargo_id = assertion["cargo_id"]
        assertion_cargo_id = None if assertion_cargo_id is None else int(assertion_cargo_id)
        if (
            assertion_cargo_id is not None
            and extraction_cargo_id is not None
            and assertion_cargo_id != extraction_cargo_id
        ):
            inconsistent_assertions += 1
            continue

        extraction_source_id = assertion["extraccion_fuente_id"]
        if (
            extraction_source_id is not None
            and int(extraction_source_id) != int(assertion["fuente_id"])
        ):
            inconsistent_assertions += 1
            continue

        cargo_id = assertion_cargo_id if assertion_cargo_id is not None else extraction_cargo_id
        if cargo_id is None:
            continue

        cell = cell_by_id[cell_id]
        if (
            assertion["cargo_encontrado_id"] is None
            or assertion["familia_funcional"] != cell["familia"]
            or assertion["nivel"] != cell["nivel"]
        ):
            inconsistent_assertions += 1
            continue
        if not _matches_nature(assertion, organization_is_simulated):
            inconsistent_assertions += 1
            continue

        cell_assertions.setdefault(cell_id, []).append(assertion)

    if inconsistent_assertions:
        raise RuntimeError(
            "No se puede calcular el mapa: se detectaron "
            f"{inconsistent_assertions} afirmación(es) activa(s) con asociaciones de celda, "
            "cargo u organización incompatibles."
        )

    result_cells = []
    voids = []
    for source_cell in cells:
        cell_id = int(source_cell["celda_matriz_id"])
        applicable = int(source_cell["aplicable"]) == 1
        cell_claims = cell_assertions.get(cell_id, [])
        coverage = _classify_coverage(applicable, cell_claims)
        cargo_ids = {
            int(assertion["cargo_encontrado_id"])
            for assertion in cell_claims
        }
        gap_reason = _gap_reason(coverage, cell_claims) if coverage in _GAP_STATES else None
        task = (
            _corrective_task(str(source_cell["familia"]), str(source_cell["nivel"]))
            if gap_reason is not None
            else None
        )
        result_cell = {
            "celda_matriz_id": cell_id,
            "familia": str(source_cell["familia"]),
            "nivel": str(source_cell["nivel"]),
            "aplicable": applicable,
            "prioridad": source_cell["prioridad"],
            "estado_investigacion": source_cell["estado_investigacion"],
            "estado_cobertura": coverage,
            "cantidad_cargos": len(cargo_ids),
            "cantidad_afirmaciones": len(cell_claims),
            "motivo_vacio": gap_reason,
            "tarea_correctiva": task,
        }
        result_cells.append(result_cell)
        if gap_reason is not None:
            voids.append(
                {
                    "celda_matriz_id": cell_id,
                    "motivo": gap_reason,
                    "tarea_correctiva": task,
                }
            )

    return {
        "expediente_id": int(expedition["expediente_id"]),
        "organizacion_id": organization_id,
        "organizacion_simulada": organization_is_simulated == 1,
        "celdas": result_cells,
        "vacios": voids,
        "resultado_parcial": False,
        "resultado_completo": True,
        "causa_parcial": None,
        "mensaje_cierre": _CLOSURE_MESSAGE if not voids else None,
    }


@mcp.tool()
def buscar_cargos(
    familia: str = "",
    nivel: str = "",
    solo_sin_titular: bool = False,
) -> list[dict[str, Any]]:
    """Busca cargos por familia/nivel y, opcionalmente, solo los que no tienen vínculo registrado."""
    if len(familia) > 255 or len(nivel) > 100:
        raise ValueError("Los filtros exceden la longitud permitida.")

    query = """
        SELECT
            cargo.cargo_id,
            cargo.identificador_visible,
            cargo.titulo_original,
            cargo.traduccion_titulo,
            cargo.familia_funcional,
            cargo.nivel,
            cargo.es_vacante,
            afirmacion.estado_evidencia,
            afirmacion.estado_vigencia,
            CASE
                WHEN EXISTS (
                    SELECT 1
                    FROM vinculos AS vinculo
                    WHERE vinculo.cargo_id = cargo.cargo_id
                ) THEN 'Con vínculo registrado'
                ELSE 'Sin vínculo registrado'
            END AS estado_titular
        FROM cargos AS cargo
        LEFT JOIN afirmaciones AS afirmacion
            ON afirmacion.afirmacion_id = (
                SELECT candidata.afirmacion_id
                FROM afirmaciones AS candidata
                WHERE candidata.cargo_id = cargo.cargo_id
                  AND candidata.atributo = 'titulo'
                  AND candidata.estado_vigencia <> 'Histórico'
                ORDER BY candidata.fecha_creacion DESC, candidata.afirmacion_id DESC
                LIMIT 1
            )
        WHERE (%s = '' OR cargo.familia_funcional = %s)
          AND (%s = '' OR cargo.nivel = %s)
          AND (%s = 0 OR NOT EXISTS (
              SELECT 1 FROM vinculos AS titular WHERE titular.cargo_id = cargo.cargo_id
          ))
          AND NOT (
              EXISTS (
                  SELECT 1
                  FROM afirmaciones AS historica
                  WHERE historica.cargo_id = cargo.cargo_id
                    AND historica.estado_vigencia = 'Histórico'
              )
              AND NOT EXISTS (
                  SELECT 1
                  FROM afirmaciones AS vigente
                  WHERE vigente.cargo_id = cargo.cargo_id
                    AND vigente.estado_vigencia <> 'Histórico'
              )
              AND NOT EXISTS (
                  SELECT 1
                  FROM vinculos AS titular_actual
                  WHERE titular_actual.cargo_id = cargo.cargo_id
              )
          )
        ORDER BY cargo.titulo_original, cargo.cargo_id
        LIMIT 100
    """
    return _read_rows(
        query,
        (familia, familia, nivel, nivel, int(solo_sin_titular)),
    )


@mcp.tool()
def ver_afirmaciones(
    codigo: str | None = None,
    expediente_id: int | None = None,
    organizacion_id: int | None = None,
) -> list[dict[str, Any]]:
    """Consulta afirmaciones por código visible, expediente u organización."""
    selected_filters = sum(
        value is not None for value in (codigo, expediente_id, organizacion_id)
    )
    if selected_filters != 1:
        raise ValueError(
            "Indica exactamente uno de estos filtros: codigo, expediente_id u organizacion_id."
        )

    scope_parameters: tuple[Any, ...]
    if codigo is not None:
        normalized_code = codigo.strip()
        if not normalized_code or len(normalized_code) > 100:
            raise ValueError("Ingresa un código de cargo o persona válido.")
        filter_clause = """
            cargo.identificador_visible = %s
            OR persona.identificador_visible = %s
        """
        scope_parameters = (normalized_code, normalized_code)
    elif expediente_id is not None:
        selected_id = _validate_expediente_id(expediente_id)
        expedition_rows = _read_rows(
            """
            SELECT expediente.expediente_id, expediente.organizacion_id,
                   organizacion.es_simulada
            FROM expedientes AS expediente
            INNER JOIN organizaciones AS organizacion
                ON organizacion.organizacion_id = expediente.organizacion_id
            WHERE expediente.expediente_id = %s
            LIMIT 1
            """,
            (selected_id,),
        )
        if not expedition_rows:
            raise ValueError("El expediente seleccionado no existe.")
        organization_id = int(expedition_rows[0]["organizacion_id"])
        filter_clause = """
            afirmacion.organizacion_id = %s
            AND (
                afirmacion.expediente_id = %s
                OR afirmacion.expediente_id IS NULL
            )
        """
        scope_parameters = (organization_id, selected_id)
    else:
        if (
            isinstance(organizacion_id, bool)
            or not isinstance(organizacion_id, int)
            or organizacion_id < 1
        ):
            raise ValueError("Ingresa un organizacion_id entero positivo.")
        organization_rows = _read_rows(
            """
            SELECT organizacion_id, es_simulada
            FROM organizaciones
            WHERE organizacion_id = %s
            LIMIT 1
            """,
            (organizacion_id,),
        )
        if not organization_rows:
            raise ValueError("La organización seleccionada no existe.")
        filter_clause = "afirmacion.organizacion_id = %s"
        scope_parameters = (organizacion_id,)

    query = f"""
        SELECT
            afirmacion.afirmacion_id,
            afirmacion.organizacion_id,
            afirmacion.expediente_id,
            afirmacion.sujeto,
            afirmacion.atributo,
            afirmacion.valor,
            afirmacion.estado_evidencia,
            afirmacion.estado_vigencia,
            fuente.fuente_id,
            fuente.identificador_visible AS fuente,
            fuente.enlace_o_documento AS fuente_enlace_o_documento,
            fuente.tipo_fuente,
            fuente.clasificacion_evidencia,
            fuente.es_simulada,
            fuente.fecha_consulta,
            fuente.fecha_dato,
            expediente.organizacion_id AS expediente_organizacion_id,
            expediente_organizacion.es_simulada AS expediente_organizacion_es_simulada,
            cargo.es_simulado AS cargo_es_simulado,
            persona.es_simulada AS persona_es_simulada,
            extraccion.es_simulada AS extraccion_es_simulada,
            organizacion.es_simulada AS organizacion_es_simulada
        FROM afirmaciones AS afirmacion
        INNER JOIN fuentes AS fuente
            ON fuente.fuente_id = afirmacion.fuente_id
        INNER JOIN organizaciones AS organizacion
            ON organizacion.organizacion_id = afirmacion.organizacion_id
        LEFT JOIN expedientes AS expediente
            ON expediente.expediente_id = afirmacion.expediente_id
        LEFT JOIN organizaciones AS expediente_organizacion
            ON expediente_organizacion.organizacion_id = expediente.organizacion_id
        LEFT JOIN afirmacion_extraccion AS extraccion
            ON extraccion.afirmacion_id = afirmacion.afirmacion_id
        LEFT JOIN cargos AS cargo
            ON cargo.cargo_id = COALESCE(afirmacion.cargo_id, extraccion.cargo_id)
        LEFT JOIN personas AS persona
            ON persona.persona_id = extraccion.persona_id
        WHERE {filter_clause}
        ORDER BY afirmacion.fecha_creacion, afirmacion.afirmacion_id
        LIMIT 200
    """
    rows = _read_rows(query, scope_parameters)
    natures = set()
    for row in rows:
        organization_is_simulated = int(row["organizacion_es_simulada"])
        related_nature_values = (
            int(row["es_simulada"]),
            row.get("expediente_organizacion_es_simulada"),
            row.get("cargo_es_simulado"),
            row.get("persona_es_simulada"),
            row.get("extraccion_es_simulada"),
        )
        if any(
            value is not None and int(value) != organization_is_simulated
            for value in related_nature_values
        ):
            raise RuntimeError(
                "La consulta encontró una afirmación con asociaciones de naturaleza incompatible."
            )
        if (
            row.get("expediente_organizacion_id") is not None
            and int(row["expediente_organizacion_id"]) != int(row["organizacion_id"])
        ):
            raise RuntimeError(
                "La consulta encontró una afirmación vinculada a otro expediente."
            )
        nature = "DEMO" if organization_is_simulated else "REAL"
        natures.add(nature)
        row["naturaleza"] = nature
    if len(natures) > 1:
        raise RuntimeError("La consulta intentaría mezclar afirmaciones REAL y DEMO.")
    return rows


@mcp.tool()
def ver_vacios(expediente_id: int) -> dict[str, Any]:
    """Devuelve la matriz y los vacíos calculados con las reglas deterministas del auditor."""
    selected_id = _validate_expediente_id(expediente_id)
    expedition_rows = _read_rows(
        """
        SELECT expediente.expediente_id, expediente.organizacion_id, organizacion.es_simulada
        FROM expedientes AS expediente
        INNER JOIN organizaciones AS organizacion
            ON organizacion.organizacion_id = expediente.organizacion_id
        WHERE expediente.expediente_id = %s
        LIMIT 1
        """,
        (selected_id,),
    )
    if not expedition_rows:
        raise ValueError("El expediente seleccionado no existe.")
    expedition = expedition_rows[0]
    organization_id = int(expedition["organizacion_id"])

    cells = _read_rows(
        """
        SELECT
            celda_matriz_id,
            expediente_id,
            familia,
            nivel,
            aplicable,
            prioridad,
            estado_investigacion
        FROM celdas_matriz
        WHERE expediente_id = %s
        ORDER BY celda_matriz_id
        """,
        (selected_id,),
    )
    assertions = _read_rows(
        """
        SELECT
            afirmacion.afirmacion_id,
            afirmacion.celda_matriz_id,
            afirmacion.cargo_id,
            afirmacion.estado_evidencia,
            afirmacion.estado_vigencia,
            afirmacion.es_historico,
            afirmacion.fuente_id,
            fuente.es_simulada AS fuente_es_simulada,
            extraccion.cargo_id AS extraccion_cargo_id,
            extraccion.fuente_id AS extraccion_fuente_id,
            extraccion.es_simulada AS extraccion_es_simulada,
            cargo.cargo_id AS cargo_encontrado_id,
            cargo.es_simulado AS cargo_es_simulado,
            cargo.familia_funcional,
            cargo.nivel,
            cargo_fuente.es_simulada AS cargo_fuente_es_simulada
        FROM afirmaciones AS afirmacion
        INNER JOIN fuentes AS fuente
            ON fuente.fuente_id = afirmacion.fuente_id
        LEFT JOIN afirmacion_extraccion AS extraccion
            ON extraccion.afirmacion_id = afirmacion.afirmacion_id
        LEFT JOIN cargos AS cargo
            ON cargo.cargo_id = COALESCE(afirmacion.cargo_id, extraccion.cargo_id)
        LEFT JOIN fuentes AS cargo_fuente
            ON cargo_fuente.fuente_id = cargo.fuente_id
        WHERE afirmacion.expediente_id = %s
          AND afirmacion.organizacion_id = %s
          AND afirmacion.celda_matriz_id IS NOT NULL
        ORDER BY afirmacion.afirmacion_id
        """,
        (selected_id, organization_id),
    )
    return _build_audit_result(expedition, cells, assertions)


@mcp.tool()
def ver_expediente(expediente_id: int) -> dict[str, Any]:
    """Devuelve la ficha del expediente seleccionado y las acciones R01 persistidas."""
    selected_id = _validate_expediente_id(expediente_id)
    expedition_rows = _read_rows(
        """
        SELECT
            expediente.expediente_id,
            expediente.organizacion_id,
            expediente.cliente,
            expediente.oferta,
            expediente.ruta,
            expediente.objetivo,
            organizacion.es_simulada
        FROM expedientes AS expediente
        INNER JOIN organizaciones AS organizacion
            ON organizacion.organizacion_id = expediente.organizacion_id
        WHERE expediente.expediente_id = %s
        LIMIT 1
        """,
        (selected_id,),
    )
    if not expedition_rows:
        raise ValueError("El expediente seleccionado no existe.")
    expedition = expedition_rows[0]
    actions = _read_rows(
        """
        SELECT accion.accion_id, accion.descripcion_paso, accion.estado
        FROM acciones AS accion
        WHERE accion.expediente_id = %s
          AND (
              accion.plan_r01_id = (
                  SELECT MAX(plan.plan_r01_id)
                  FROM planes_r01 AS plan
                  WHERE plan.expediente_id = %s
              )
              OR (
                  accion.plan_r01_id IS NULL
                  AND NOT EXISTS (
                      SELECT 1
                      FROM planes_r01 AS plan_existente
                      WHERE plan_existente.expediente_id = %s
                  )
              )
          )
        ORDER BY accion.accion_id
        """,
        (selected_id, selected_id, selected_id),
    )
    simulated = int(expedition["es_simulada"]) == 1
    return {
        "expediente_id": int(expedition["expediente_id"]),
        "organizacion_id": int(expedition["organizacion_id"]),
        "naturaleza": "DEMO" if simulated else "REAL",
        "organizacion_simulada": simulated,
        "cliente": expedition["cliente"],
        "oferta": expedition["oferta"],
        "ruta": expedition["ruta"],
        "objetivo": expedition["objetivo"],
        "acciones_r01": [
            {
                "accion_id": int(action["accion_id"]),
                "descripcion_paso": action["descripcion_paso"],
                "estado": action["estado"],
            }
            for action in actions
        ],
    }


if __name__ == "__main__":
    mcp.run(transport="stdio")
