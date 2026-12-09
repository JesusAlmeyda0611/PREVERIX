from __future__ import annotations

import importlib.util
import json
import re
import shutil
import subprocess
import sys
import unittest
from pathlib import Path
from unittest.mock import patch


ROOT = Path(__file__).resolve().parents[2]
SERVER_PATH = ROOT / "mcp" / "server.py"
PHP_AUDITOR_PATH = ROOT / "app" / "services" / "AuditorVacios.php"

spec = importlib.util.spec_from_file_location("preverix_mcp_server", SERVER_PATH)
if spec is None or spec.loader is None:
    raise RuntimeError("No se pudo cargar mcp/server.py para las pruebas.")
server = importlib.util.module_from_spec(spec)
spec.loader.exec_module(server)


def matrix_cells() -> list[dict[str, object]]:
    families = ["Cadena de suministro", "Compras de bienes", "Materiales y almacenes"]
    levels = ["Gerencia", "Jefatura / superint.", "Profesional"]
    return [
        {
            "celda_matriz_id": 10 + index,
            "expediente_id": 2,
            "familia": family,
            "nivel": level,
            "aplicable": 1,
            "prioridad": "Media",
            "estado_investigacion": "Pendiente",
        }
        for index, (family, level) in enumerate(
            (family, level) for family in families for level in levels
        )
    ]


def demo_assertion(**overrides: object) -> dict[str, object]:
    assertion: dict[str, object] = {
        "afirmacion_id": 86,
        "celda_matriz_id": 10,
        "cargo_id": 1,
        "estado_evidencia": "Declarado por el profesional",
        "estado_vigencia": "Vigencia pendiente",
        "es_historico": 0,
        "fuente_id": 5,
        "fuente_es_simulada": 1,
        "extraccion_cargo_id": None,
        "extraccion_fuente_id": None,
        "extraccion_es_simulada": None,
        "cargo_encontrado_id": 1,
        "cargo_es_simulado": 1,
        "familia_funcional": "Cadena de suministro",
        "nivel": "Gerencia",
        "cargo_fuente_es_simulada": 1,
    }
    assertion.update(overrides)
    return assertion


def real_organization_assertion(**overrides: object) -> dict[str, object]:
    assertion: dict[str, object] = {
        "afirmacion_id": 4,
        "organizacion_id": 1,
        "expediente_id": 1,
        "sujeto": "Sección Proveedores de Las Bambas",
        "atributo": "Registro de proveedores",
        "valor": "La página consultada contiene una sección de registro de proveedores.",
        "estado_evidencia": "Confirmado por el cliente",
        "estado_vigencia": "Vigente con evidencia",
        "fuente_id": 2,
        "fuente": None,
        "fuente_enlace_o_documento": "Título: Proveedores. URL: https://www.lasbambas.com/proveedores",
        "tipo_fuente": "Oficial de la organización",
        "clasificacion_evidencia": "Oficial del cliente",
        "es_simulada": 0,
        "fecha_consulta": "2026-12-06",
        "fecha_dato": None,
        "organizacion_es_simulada": 0,
    }
    assertion.update(overrides)
    return assertion


class McpToolTests(unittest.TestCase):
    def setUp(self) -> None:
        self.expedition = {
            "expediente_id": 2,
            "organizacion_id": 2,
            "es_simulada": 1,
        }

    def test_ver_vacios_returns_demo_matrix_and_preserves_nature(self) -> None:
        with patch.object(
            server,
            "_read_rows",
            side_effect=[
                [self.expedition],
                matrix_cells(),
                [demo_assertion()],
            ],
        ) as read_rows:
            result = server.ver_vacios(2)

        self.assertTrue(result["organizacion_simulada"])
        self.assertEqual(len(result["celdas"]), 9)
        self.assertEqual(result["celdas"][0]["estado_cobertura"], "Evidencia parcial")
        self.assertEqual(result["celdas"][0]["cantidad_cargos"], 1)
        self.assertEqual(result["celdas"][0]["cantidad_afirmaciones"], 1)
        self.assertEqual(result["celdas"][0]["motivo_vacio"],
                         "Hay afirmaciones declaradas o reportadas por terceros, pero ninguna está confirmada por el cliente.")
        self.assertEqual(
            [cell["estado_cobertura"] for cell in result["celdas"][1:]],
            ["Sin evidencia"] * 8,
        )
        self.assertIsNone(result["mensaje_cierre"])
        self.assertEqual(read_rows.call_count, 3)
        self.assertTrue(all(call.args[0].lstrip().upper().startswith("SELECT") for call in read_rows.call_args_list))
        self.assertTrue(all(call.args[1] == (2,) or call.args[1] == (2, 2) for call in read_rows.call_args_list))

    def test_ver_vacios_rejects_mixed_real_and_demo_evidence(self) -> None:
        with patch.object(
            server,
            "_read_rows",
            side_effect=[
                [{**self.expedition, "es_simulada": 0}],
                matrix_cells(),
                [demo_assertion()],
            ],
        ):
            with self.assertRaisesRegex(RuntimeError, "asociaciones de celda"):
                server.ver_vacios(1)

    def test_ver_vacios_excludes_historical_claims_like_php_auditor(self) -> None:
        historical = demo_assertion(es_historico=1, estado_vigencia="Histórico")
        with patch.object(
            server,
            "_read_rows",
            side_effect=[[self.expedition], matrix_cells(), [historical]],
        ):
            result = server.ver_vacios(2)

        self.assertEqual(result["celdas"][0]["estado_cobertura"], "Sin evidencia")
        self.assertEqual(result["celdas"][0]["cantidad_afirmaciones"], 0)

    def test_ver_vacios_returns_exact_closure_when_all_cells_are_covered(self) -> None:
        cells = matrix_cells()
        assertions = [
            demo_assertion(
                afirmacion_id=100 + index,
                celda_matriz_id=cell["celda_matriz_id"],
                estado_evidencia="Confirmado por el cliente",
                estado_vigencia="Vigente con evidencia",
                familia_funcional=cell["familia"],
                nivel=cell["nivel"],
                cargo_id=100 + index,
                cargo_encontrado_id=100 + index,
            )
            for index, cell in enumerate(cells)
        ]
        result = server._build_audit_result(self.expedition, cells, assertions)

        self.assertEqual(
            result["mensaje_cierre"],
            "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos",
        )
        self.assertEqual(result["vacios"], [])
        self.assertEqual(
            {cell["estado_cobertura"] for cell in result["celdas"]},
            {"Con evidencia del cliente"},
        )

    def test_ver_expediente_returns_persisted_actions_without_invention(self) -> None:
        expedition = {
            "expediente_id": 1,
            "organizacion_id": 1,
            "cliente": "Minera Las Bambas",
            "oferta": "Oferta persistida",
            "ruta": "R00",
            "objetivo": "Objetivo persistido",
            "es_simulada": 0,
        }
        actions = [
            {
                "accion_id": action_id,
                "descripcion_paso": f"Acción persistida {action_id}",
                "estado": "Pendiente",
            }
            for action_id in range(1, 7)
        ]
        with patch.object(server, "_read_rows", side_effect=[[expedition], actions]) as read_rows:
            result = server.ver_expediente(1)

        self.assertEqual(result["naturaleza"], "REAL")
        self.assertEqual(result["ruta"], "R00")
        self.assertEqual(result["acciones_r01"], actions)
        self.assertEqual(read_rows.call_count, 2)
        self.assertTrue(all(call.args[0].lstrip().upper().startswith("SELECT") for call in read_rows.call_args_list))
        action_query, action_parameters = read_rows.call_args_list[1].args
        self.assertIn("MAX(plan.plan_r01_id)", action_query)
        self.assertEqual(action_parameters, (1, 1, 1))

    def test_ver_afirmaciones_includes_unattached_claims_in_selected_expedition(self) -> None:
        expedition = {
            "expediente_id": 1,
            "organizacion_id": 1,
            "es_simulada": 0,
        }
        claim = real_organization_assertion(cargo_id=None, persona_id=None)
        with patch.object(
            server, "_read_rows", side_effect=[[expedition], [claim]]
        ) as read_rows:
            result = server.ver_afirmaciones(expediente_id=1)

        self.assertEqual(len(result), 1)
        self.assertEqual(result[0]["naturaleza"], "REAL")
        self.assertEqual(result[0]["tipo_fuente"], "Oficial de la organización")
        self.assertIn("/proveedores", result[0]["fuente_enlace_o_documento"])
        self.assertIn("afirmacion.expediente_id = %s", read_rows.call_args.args[0])
        self.assertIn("afirmacion.expediente_id IS NULL", read_rows.call_args.args[0])
        self.assertEqual(read_rows.call_args.args[1], (1, 1))

    def test_ver_afirmaciones_can_scope_to_organization(self) -> None:
        with patch.object(
            server,
            "_read_rows",
            side_effect=[
                [{"organizacion_id": 1, "es_simulada": 0}],
                [real_organization_assertion(expediente_id=None)],
            ],
        ) as read_rows:
            result = server.ver_afirmaciones(organizacion_id=1)

        self.assertEqual(len(result), 1)
        self.assertEqual(result[0]["naturaleza"], "REAL")
        self.assertEqual(read_rows.call_args.args[1], (1,))

    def test_ver_afirmaciones_keeps_demo_scope_separate(self) -> None:
        expedition = {
            "expediente_id": 2,
            "organizacion_id": 2,
            "es_simulada": 1,
        }
        claim = real_organization_assertion(
            organizacion_id=2,
            expediente_id=2,
            es_simulada=1,
            organizacion_es_simulada=1,
        )
        with patch.object(server, "_read_rows", side_effect=[[expedition], [claim]]) as read_rows:
            result = server.ver_afirmaciones(expediente_id=2)

        self.assertEqual(result[0]["naturaleza"], "DEMO")
        self.assertEqual(read_rows.call_args.args[1], (2, 2))

    def test_ver_afirmaciones_rejects_missing_or_ambiguous_scope(self) -> None:
        for filters in (
            {},
            {"codigo": "DEMO-CARGO-1", "expediente_id": 2},
            {"organizacion_id": True},
        ):
            with self.subTest(filters=filters), self.assertRaises(ValueError):
                server.ver_afirmaciones(**filters)

    def test_ver_afirmaciones_rejects_mixed_real_and_demo_sources(self) -> None:
        expedition = {
            "expediente_id": 1,
            "organizacion_id": 1,
            "es_simulada": 0,
        }
        claim = real_organization_assertion(es_simulada=1)
        with patch.object(server, "_read_rows", side_effect=[[expedition], [claim]]):
            with self.assertRaisesRegex(RuntimeError, "naturaleza incompatible"):
                server.ver_afirmaciones(expediente_id=1)

    def test_demo_expediente_returns_no_unpersisted_actions(self) -> None:
        expedition = {
            "expediente_id": 2,
            "organizacion_id": 2,
            "cliente": "PREVERIX - DEMO A2",
            "oferta": "Datos DEMO",
            "ruta": "R00",
            "objetivo": "Objetivo DEMO",
            "es_simulada": 1,
        }
        with patch.object(server, "_read_rows", side_effect=[[expedition], []]):
            result = server.ver_expediente(2)

        self.assertEqual(result["naturaleza"], "DEMO")
        self.assertEqual(result["acciones_r01"], [])

    def test_all_four_tools_use_the_shared_select_reader(self) -> None:
        expedition = {
            "expediente_id": 2,
            "organizacion_id": 2,
            "cliente": "PREVERIX - DEMO A2",
            "oferta": "Datos DEMO",
            "ruta": "R00",
            "objetivo": "Objetivo DEMO",
            "es_simulada": 1,
        }
        with patch.object(
            server,
            "_read_rows",
            side_effect=[
                [],
                [],
                [self.expedition],
                matrix_cells(),
                [],
                [expedition],
                [],
            ],
        ) as read_rows:
            server.buscar_cargos()
            server.ver_afirmaciones("DEMO-CARGO-1")
            server.ver_vacios(2)
            server.ver_expediente(2)

        self.assertEqual(read_rows.call_count, 7)
        self.assertTrue(
            all(
                call.args[0].lstrip().upper().startswith("SELECT")
                for call in read_rows.call_args_list
            )
        )

    def test_expediente_id_must_be_a_positive_integer(self) -> None:
        for value in (0, -1, True, "2"):
            with self.subTest(value=value), self.assertRaises(ValueError):
                server._validate_expediente_id(value)

    @unittest.skipUnless(shutil.which("php"), "PHP CLI no está disponible para prueba de paridad.")
    def test_python_coverage_and_queries_match_php_auditor(self) -> None:
        evidence_cases = [
            {"applicable": False, "assertions": []},
            {"applicable": True, "assertions": []},
            {
                "applicable": True,
                "assertions": [
                    {"estado_evidencia": "Sugerido por PREVERIX", "estado_vigencia": "Vigencia pendiente"},
                    {"estado_evidencia": "Pendiente o en conflicto", "estado_vigencia": "Vigencia pendiente"},
                ],
            },
            {
                "applicable": True,
                "assertions": [
                    {"estado_evidencia": "Reportado por tercero", "estado_vigencia": "Vigente con evidencia"}
                ],
            },
            {
                "applicable": True,
                "assertions": [
                    {"estado_evidencia": "Confirmado por el cliente", "estado_vigencia": "Vigente con evidencia"}
                ],
            },
            {
                "applicable": True,
                "assertions": [
                    {
                        "estado_evidencia": "Corroborado por fuentes independientes",
                        "estado_vigencia": "Vigente con evidencia",
                    }
                ],
            },
            {
                "applicable": True,
                "assertions": [
                    {"estado_evidencia": "Confirmado por el cliente", "estado_vigencia": "Vigencia pendiente"}
                ],
            },
        ]
        task_cases = [
            {"family": family, "level": level}
            for family in ("Cadena de suministro", "Compras de bienes", "Materiales y almacenes")
            for level in ("Gerencia", "Jefatura / superint.", "Profesional")
        ]
        reason_cases = [
            {"coverage": "Sin evidencia", "assertions": []},
            {
                "coverage": "Solo sugerida",
                "assertions": [
                    {"estado_evidencia": "Sugerido por PREVERIX"}
                ],
            },
            {
                "coverage": "Evidencia parcial",
                "assertions": [
                    {"estado_evidencia": "Declarado por el profesional"}
                ],
            },
            {
                "coverage": "Evidencia parcial",
                "assertions": [
                    {"estado_evidencia": "Confirmado por el cliente"}
                ],
            },
        ]
        php_service = str(PHP_AUDITOR_PATH).replace("\\", "\\\\").replace("'", "\\'")
        php_code = (
            f"require '{php_service}';"
            "$data=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);"
            "$gapReason=new ReflectionMethod('AuditorVacios','gapReason');"
            "$gapReason->setAccessible(true);"
            "$coverage=array_map(static fn($case)=>AuditorVacios::classify("
            "(bool)$case['applicable'],$case['assertions']),$data['coverage']);"
            "$tasks=array_map(static fn($case)=>AuditorVacios::correctiveTask("
            "$case['family'],$case['level']),$data['tasks']);"
            "$reasons=array_map(static fn($case)=>$gapReason->invoke("
            "null,$case['coverage'],$case['assertions']),$data['reasons']);"
            "echo json_encode(['coverage'=>$coverage,'tasks'=>$tasks,'reasons'=>$reasons,"
            "'closure'=>AuditorVacios::CLOSURE_MESSAGE],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);"
        )
        process = subprocess.run(
            ["php", "-r", php_code],
            input=json.dumps(
                {
                    "coverage": evidence_cases,
                    "tasks": task_cases,
                    "reasons": reason_cases,
                },
                ensure_ascii=False,
            ),
            text=True,
            encoding="utf-8",
            capture_output=True,
            check=True,
        )
        php_result = json.loads(process.stdout)
        python_coverage = [
            server._classify_coverage(case["applicable"], case["assertions"])
            for case in evidence_cases
        ]
        python_tasks = [
            server._corrective_task(case["family"], case["level"])
            for case in task_cases
        ]
        python_reasons = [
            server._gap_reason(case["coverage"], case["assertions"])
            for case in reason_cases
        ]
        self.assertEqual(python_coverage, php_result["coverage"])
        self.assertEqual(python_tasks, php_result["tasks"])
        self.assertEqual(python_reasons, php_result["reasons"])
        self.assertEqual(server._CLOSURE_MESSAGE, php_result["closure"])

    def test_schema_and_migration_grant_only_select_to_mcp_role(self) -> None:
        for relative_path in (
            Path("database") / "schema.sql",
            Path("database") / "migracion_dia5_mcp_tools.sql",
            Path("database") / "migracion_dia5_r01.sql",
        ):
            text = (ROOT / relative_path).read_text(encoding="utf-8")
            text = re.sub(r"(?m)^[ \t]*--[^\r\n]*", "", text)
            grants = [
                statement.strip()
                for statement in text.split(";")
                if "TO 'preverix_mcp_ro'" in statement
            ]
            grants = [grant for grant in grants if grant]
            self.assertTrue(grants, str(relative_path))
            for grant in grants:
                self.assertRegex(grant.upper(), r"^GRANT\s+SELECT\s*\(")
                self.assertNotRegex(
                    grant.upper(),
                    r"\b(INSERT|UPDATE|DELETE|CREATE|ALTER|DROP|TRIGGER|EXECUTE|ALL PRIVILEGES)\b",
                )


if __name__ == "__main__":
    unittest.main()
