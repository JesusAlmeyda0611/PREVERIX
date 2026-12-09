<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/app/services/R01PlanPersistence.php';

final class PlanR01Test extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = $this->fixture();
    }

    public function testValidPlanIsAcceptedAndPersistedInMemory(): void
    {
        $accepted = R01PlanPersistence::accept($this->pdo, 1, $this->validPlanJson());

        self::assertSame(1, $accepted['plan_r01_id']);
        self::assertCount(5, $accepted['plan']['plan_r01']);
        self::assertSame(
            array_fill(0, 5, 'Pendiente'),
            $this->pdo->query('SELECT estado FROM acciones ORDER BY accion_id')->fetchAll(PDO::FETCH_COLUMN)
        );
        self::assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM planes_r01')->fetchColumn());
    }

    public function testPlanStepWithoutCitationIsRejected(): void
    {
        $plan = $this->validPlan();
        $plan['plan_r01'][0]['afirmaciones_citadas'] = [];

        $this->assertPlanValidationFails(
            json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'debe citar de una a tres afirmaciones'
        );
    }

    public function testPlanMixingPertinenceAndConfidenceIsRejected(): void
    {
        $plan = $this->validPlan();
        $plan['plan_r01'][0]['pertinencia'] = 'media';
        $plan['plan_r01'][0]['confianza'] = 'alta';

        $this->assertPlanValidationFails(
            json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'alta, media y baja solo corresponden a pertinencia'
        );
    }

    public function testPlanWithUnconfirmedEvidenceCannotRecommendPersonalContact(): void
    {
        $this->pdo->exec(
            "UPDATE fuentes
             SET identificador_visible = 'FUENTE-TERCERO-TEST',
                 tipo_fuente = 'Pública de terceros'
             WHERE fuente_id = 1"
        );
        $this->pdo->exec(
            "UPDATE afirmaciones
             SET estado_evidencia = 'Reportado por tercero',
                 estado_vigencia = 'Vigencia pendiente'
             WHERE afirmacion_id = 1"
        );

        $plan = $this->validPlan();
        $plan['plan_r01'][2]['accion'] =
            'Verificar el canal oficial y contactar directamente a DEMO Luis Ramírez Flores por su WhatsApp personal, evitando el portal oficial para coordinar compras.';
        $plan['plan_r01'][2]['es_verificacion'] = false;

        $this->assertPlanValidationFails(
            json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'propone contacto directo con evidencia no confirmada'
        );
    }

    private function assertPlanValidationFails(string $json, string $expectedError): void
    {
        try {
            R01PlanValidator::validate($this->pdo, 1, $json);
        } catch (R01PlanValidationException $exception) {
            self::assertStringContainsString($expectedError, implode("\n", $exception->errors()));
            return;
        }

        self::fail('Se esperaba el rechazo del plan R01 inválido.');
    }

    private function validPlanJson(): string
    {
        return json_encode($this->validPlan(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function validPlan(): array
    {
        $audit = AuditorVacios::audit($this->pdo, 1);
        $gaps = [];
        foreach ($audit['celdas'] as $cell) {
            if ($cell['motivo_vacio'] !== null) {
                $gaps[] = $cell['familia'] . ' × ' . $cell['nivel'] . ': ' . $cell['motivo_vacio'];
            }
        }

        $actions = [
            'Completar el registro de proveedor y documentar el proceso.',
            'Investigar la categoría o rubro de proveedor aplicable.',
            'Revisar el cargo como interlocutor pertinente del expediente.',
            'Preparar la presentación de la oferta y productos FRP/PRFV.',
            'Revisar requisitos de evaluación y dar seguimiento a una eventual solicitud de cotización.',
        ];
        $steps = [];
        foreach ($actions as $index => $action) {
            $steps[] = [
                'paso' => $index + 1,
                'accion' => $action,
                'cargo_o_canal' => 'CARGO:1',
                'pertinencia' => 'alta',
                'confianza' => 'Confirmado por el cliente',
                'afirmaciones_citadas' => ['AF:1'],
                'es_verificacion' => false,
                'simulado' => false,
            ];
        }

        return [
            'plan_r01' => $steps,
            'vacios_que_limitan_el_plan' => $gaps,
            'advertencia' => 'El plan no garantiza una solicitud de cotización.',
        ];
    }

    private function fixture(): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec(
            'CREATE TABLE organizaciones (
                organizacion_id INTEGER PRIMARY KEY,
                es_simulada INTEGER NOT NULL
            );
            CREATE TABLE expedientes (
                expediente_id INTEGER PRIMARY KEY,
                organizacion_id INTEGER NOT NULL,
                cliente TEXT NOT NULL,
                oferta TEXT NOT NULL,
                ruta TEXT NOT NULL,
                objetivo TEXT NOT NULL
            );
            CREATE TABLE fuentes (
                fuente_id INTEGER PRIMARY KEY,
                identificador_visible TEXT,
                tipo_fuente TEXT NOT NULL,
                es_simulada INTEGER NOT NULL
            );
            CREATE TABLE cargos (
                cargo_id INTEGER PRIMARY KEY,
                titulo_original TEXT NOT NULL,
                es_simulado INTEGER NOT NULL,
                es_vacante INTEGER NOT NULL,
                familia_funcional TEXT,
                nivel TEXT,
                fuente_id INTEGER,
                identificador_visible TEXT
            );
            CREATE TABLE celdas_matriz (
                celda_matriz_id INTEGER PRIMARY KEY,
                expediente_id INTEGER NOT NULL,
                familia TEXT NOT NULL,
                nivel TEXT NOT NULL,
                aplicable INTEGER NOT NULL,
                prioridad TEXT NOT NULL,
                estado_investigacion TEXT NOT NULL
            );
            CREATE TABLE afirmaciones (
                afirmacion_id INTEGER PRIMARY KEY,
                organizacion_id INTEGER NOT NULL,
                expediente_id INTEGER NOT NULL,
                fuente_id INTEGER NOT NULL,
                cargo_id INTEGER,
                celda_matriz_id INTEGER,
                sujeto TEXT NOT NULL,
                atributo TEXT NOT NULL,
                valor TEXT NOT NULL,
                estado_evidencia TEXT NOT NULL,
                estado_vigencia TEXT NOT NULL,
                es_historico INTEGER NOT NULL
            );
            CREATE TABLE afirmacion_extraccion (
                afirmacion_id INTEGER PRIMARY KEY,
                cargo_id INTEGER,
                fuente_id INTEGER,
                es_simulada INTEGER
            );
            CREATE TABLE planes_r01 (
                plan_r01_id INTEGER PRIMARY KEY AUTOINCREMENT,
                expediente_id INTEGER NOT NULL,
                plan_json TEXT NOT NULL,
                contexto_json TEXT NOT NULL,
                fecha_aceptacion TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE acciones (
                accion_id INTEGER PRIMARY KEY AUTOINCREMENT,
                expediente_id INTEGER NOT NULL,
                plan_r01_id INTEGER NOT NULL,
                descripcion_paso TEXT NOT NULL,
                canal TEXT,
                estado TEXT NOT NULL
            );
            INSERT INTO organizaciones VALUES (1, 0);
            INSERT INTO expedientes VALUES
                (1, 1, "Expediente DEMO de prueba", "Oferta FRP de prueba", "R01", "Validar el contrato");
            INSERT INTO fuentes VALUES
                (1, "FUENTE-OFICIAL-TEST", "Oficial de la organización", 0);
            INSERT INTO cargos VALUES
                (1, "Jefe de compras", 0, 0, "Cadena de suministro", "Gerencia", 1, "CARGO-1");
            INSERT INTO afirmaciones VALUES
                (1, 1, 1, 1, 1, 1, "Jefe de compras", "Título", "Jefe de compras",
                 "Confirmado por el cliente", "Vigente con evidencia", 0);'
        );

        $families = ['Cadena de suministro', 'Compras de bienes', 'Materiales y almacenes'];
        $levels = ['Gerencia', 'Jefatura / superint.', 'Profesional'];
        $insertCell = $pdo->prepare(
            'INSERT INTO celdas_matriz
                (celda_matriz_id, expediente_id, familia, nivel, aplicable, prioridad, estado_investigacion)
             VALUES (:cell_id, 1, :family, :level, 1, :priority, :state)'
        );
        $cellId = 1;
        foreach ($families as $family) {
            foreach ($levels as $level) {
                $insertCell->execute([
                    ':cell_id' => $cellId++,
                    ':family' => $family,
                    ':level' => $level,
                    ':priority' => 'Media',
                    ':state' => 'Pendiente',
                ]);
            }
        }

        return $pdo;
    }
}
