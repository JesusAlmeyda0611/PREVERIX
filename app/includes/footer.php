<?php
declare(strict_types=1);
?>
        </main>
        <footer class="page-footer">
            <span>PREVERIX · Información trazable para decisiones responsables</span>
            <span><?= $activePage === 'directorio'
                ? 'Cargos, personas y vínculos se presentan como registros distintos.'
                : ($activePage === 'evidencias'
                    ? 'Las afirmaciones y sus versiones se consultan junto con sus fuentes.'
                    : ($activePage === 'afirmaciones'
                        ? 'Las nuevas versiones se registran mediante el procedimiento de base de datos.'
                        : 'Los datos de ficha se mantienen separados de las afirmaciones y sus fuentes.')) ?></span>
        </footer>
    </div>
</div>
<script src="assets/js/app.js" defer></script>
</body>
</html>
