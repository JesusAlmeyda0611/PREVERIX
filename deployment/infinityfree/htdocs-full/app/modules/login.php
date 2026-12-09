<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/Auth.php';

$pageTitle = 'Acceso de edición';
$activePage = 'login';
$loginError = null;
$config = require dirname(__DIR__) . '/config/public.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
        $loginError = 'La sesión expiró. Recarga el formulario.';
    } elseif (Auth::isLocked()) {
        $loginError = 'Demasiados intentos. Espera quince minutos.';
    } else {
        $password = $_POST['password'] ?? '';
        if (!is_string($password) || !Auth::authenticate($password, $config['auth'] ?? [])) {
            Auth::registerFailedAttempt();
            $loginError = 'Credenciales inválidas.';
        } else {
            header('Location: index.php?page=expediente', true, 303);
            exit;
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <span class="eyebrow">DEMO PÚBLICA · OPERACIONES PROTEGIDAS</span>
        <h1>Acceso de edición</h1>
        <p>La consulta pública permanece abierta. La edición requiere autenticación.</p>
    </div>
</section>

<section class="form-card login-card">
    <?php if ($loginError !== null): ?>
        <div class="notice notice-error" role="alert"><?= e($loginError) ?></div>
    <?php endif; ?>
    <form method="post" action="index.php?page=login">
        <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
        <div class="field-group">
            <label for="public-password">Contraseña de edición</label>
            <input id="public-password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Ingresar</button>
            <a class="button button-secondary" href="index.php?page=auditoria">Continuar como consulta</a>
        </div>
    </form>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
