<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/app/services/AuditorVacios.php';

final class AuditorTest extends TestCase
{
    public function testCellWithoutEvidenceIsClassifiedAsSinEvidencia(): void
    {
        self::assertSame('Sin evidencia', AuditorVacios::classify(true, []));
    }

    public function testCellWithOnlySuggestedEvidenceIsClassifiedAsSoloSugerida(): void
    {
        self::assertSame(
            'Solo sugerida',
            AuditorVacios::classify(true, [[
                'estado_evidencia' => 'Sugerido por PREVERIX',
                'estado_vigencia' => 'Vigencia pendiente',
            ]])
        );
    }

    public function testCurrentCustomerEvidenceCoversApplicableCell(): void
    {
        self::assertSame(
            'Con evidencia del cliente',
            AuditorVacios::classify(true, [[
                'estado_evidencia' => 'Confirmado por el cliente',
                'estado_vigencia' => 'Vigente con evidencia',
            ]])
        );
    }

    public function testCompleteMatrixReturnsExactClosureMessageFromD0(): void
    {
        $pdo = $this->fullyCoveredMatrix();

        $report = AuditorVacios::audit($pdo, 1);

        self::assertCount(9, $report['celdas']);
        self::assertSame([], $report['vacios']);
        self::assertSame(
            'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',
            $report['mensaje_cierre']
        );
    }

    private function fullyCoveredMatrix(): PDO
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
                organizacion_id INTEGER NOT NULL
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
            CREATE TABLE fuentes (
                fuente_id INTEGER PRIMARY KEY,
                es_simulada INTEGER NOT NULL
            );
            CREATE TABLE cargos (
                cargo_id INTEGER PRIMARY KEY,
                identificador_visible TEXT,
                es_simulado INTEGER NOT NULL,
                titulo_original TEXT NOT NULL,
                familia_funcional TEXT,
                nivel TEXT,
                fuente_id INTEGER
            );
            CREATE TABLE afirmaciones (
                afirmacion_id INTEGER PRIMARY KEY,
                organizacion_id INTEGER NOT NULL,
                expediente_id INTEGER,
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
                fuente_id INTEGER,
                cargo_id INTEGER,
                es_simulada INTEGER
            );
            INSERT INTO organizaciones VALUES (1, 0);
            INSERT INTO expedientes VALUES (1, 1);
            INSERT INTO fuentes VALUES (1, 0);'
        );

        $families = ['Cadena de suministro', 'Compras de bienes', 'Materiales y almacenes'];
        $levels = ['Gerencia', 'Jefatura / superint.', 'Profesional'];
        $insertCell = $pdo->prepare(
            'INSERT INTO celdas_matriz
                (celda_matriz_id, expediente_id, familia, nivel, aplicable, prioridad, estado_investigacion)
             VALUES (:cell_id, 1, :family, :level, 1, :priority, :state)'
        );
        $insertCargo = $pdo->prepare(
            'INSERT INTO cargos
                (cargo_id, identificador_visible, es_simulado, titulo_original, familia_funcional, nivel, fuente_id)
             VALUES (:cargo_id, NULL, 0, :title, :family, :level, 1)'
        );
        $insertClaim = $pdo->prepare(
            'INSERT INTO afirmaciones
                (afirmacion_id, organizacion_id, expediente_id, fuente_id, cargo_id, celda_matriz_id,
                 sujeto, atributo, valor, estado_evidencia, estado_vigencia, es_historico)
             VALUES (:claim_id, 1, 1, 1, :cargo_id, :cell_id, :subject, :attribute, :value,
                     :evidence, :vigency, 0)'
        );

        $cellId = 1;
        foreach ($families as $family) {
            foreach ($levels as $level) {
                $title = 'Cargo de prueba ' . $cellId;
                $insertCell->execute([
                    ':cell_id' => $cellId,
                    ':family' => $family,
                    ':level' => $level,
                    ':priority' => 'Media',
                    ':state' => 'Pendiente',
                ]);
                $insertCargo->execute([
                    ':cargo_id' => $cellId,
                    ':title' => $title,
                    ':family' => $family,
                    ':level' => $level,
                ]);
                $insertClaim->execute([
                    ':claim_id' => $cellId,
                    ':cargo_id' => $cellId,
                    ':cell_id' => $cellId,
                    ':subject' => $title,
                    ':attribute' => 'Título',
                    ':value' => $title,
                    ':evidence' => 'Confirmado por el cliente',
                    ':vigency' => 'Vigente con evidencia',
                ]);
                $cellId++;
            }
        }

        return $pdo;
    }
}
