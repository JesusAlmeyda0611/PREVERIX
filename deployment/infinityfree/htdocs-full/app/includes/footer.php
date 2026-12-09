<?php
declare(strict_types=1);
?>
        </main>
        <footer class="page-footer">
            <span>PREVERIX · Información trazable para decisiones responsables</span>
            <span><?=
                match ($activePage) {
                    'directorio' => 'Cargos, personas y vínculos se presentan como registros distintos.',
                    'evidencias' => 'Las afirmaciones y sus versiones se consultan junto con sus fuentes.',
                    'afirmaciones' => 'Las nuevas versiones se registran mediante el procedimiento de base de datos.',
                    'extractor' => 'Gemini propone; PHP verifica y persiste solo dentro de los límites DEMO.',
                    'auditoria' => 'La cobertura solo cuenta afirmaciones no históricas y asociadas explícitamente a la celda.',
                    'simulacion-a2' => 'La cobertura completa de esta vista es sintética y no se persiste.',
                    'estratega' => 'Solo una persona autenticada acepta el plan; PHP valida las citas antes de guardar.',
                    'reporte-r01' => 'El reporte conserva la fotografía de evidencia usada al aceptar el plan.',
                    default => 'Los datos de ficha se mantienen separados de las afirmaciones y sus fuentes.',
                }
            ?></span>
        </footer>
    </div>
</div>
<script src="assets/js/app.js?v=<?= e((string) filemtime(__DIR__ . '/../assets/js/app.js')) ?>" defer></script>
</body>
</html>
