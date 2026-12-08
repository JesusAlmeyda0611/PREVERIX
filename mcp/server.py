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
def ver_afirmaciones(codigo: str) -> list[dict[str, Any]]:
    """Consulta afirmaciones de un código visible de cargo o persona, con estados, fuente y fechas."""
    normalized_code = codigo.strip()
    if not normalized_code or len(normalized_code) > 100:
        raise ValueError("Ingresa un código de cargo o persona válido.")

    query = """
        SELECT
            afirmacion.afirmacion_id,
            afirmacion.sujeto,
            afirmacion.atributo,
            afirmacion.valor,
            afirmacion.estado_evidencia,
            afirmacion.estado_vigencia,
            fuente.fuente_id,
            fuente.identificador_visible AS fuente,
            fuente.tipo_fuente,
            fuente.clasificacion_evidencia,
            fuente.es_simulada,
            fuente.fecha_consulta,
            fuente.fecha_dato
        FROM afirmaciones AS afirmacion
        INNER JOIN fuentes AS fuente
            ON fuente.fuente_id = afirmacion.fuente_id
        LEFT JOIN afirmacion_extraccion AS extraccion
            ON extraccion.afirmacion_id = afirmacion.afirmacion_id
        LEFT JOIN cargos AS cargo
            ON cargo.cargo_id = COALESCE(afirmacion.cargo_id, extraccion.cargo_id)
        LEFT JOIN personas AS persona
            ON persona.persona_id = extraccion.persona_id
        WHERE cargo.identificador_visible = %s
           OR persona.identificador_visible = %s
        ORDER BY afirmacion.fecha_creacion, afirmacion.afirmacion_id
        LIMIT 200
    """
    return _read_rows(query, (normalized_code, normalized_code))


if __name__ == "__main__":
    mcp.run(transport="stdio")
