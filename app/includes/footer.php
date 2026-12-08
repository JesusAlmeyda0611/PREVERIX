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
                    'extractor' => 'Las propuestas del extractor no se persisten en esta fase.',
                    default => 'Los datos de ficha se mantienen separados de las afirmaciones y sus fuentes.',
                }
            ?></span>
        </footer>
    </div>
</div>
<script src="assets/js/app.js" defer></script>
</body>
</html>
