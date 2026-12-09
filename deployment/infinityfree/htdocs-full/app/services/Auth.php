<?php
declare(strict_types=1);

final class Auth
{
    public static function isAuthenticated(): bool
    {
        return ($_SESSION['public_auth'] ?? null) === 'authenticated';
    }

    public static function requireAuthenticated(): void
    {
        if (!self::isAuthenticated()) {
            header('Location: index.php?page=login', true, 303);
            exit;
        }
    }

    public static function authenticate(string $password, array $config): bool
    {
        $hash = (string) ($config['password_hash'] ?? '');
        if ($hash === '' || str_starts_with($hash, 'PENDIENTE_')) {
            return false;
        }
        if (!password_verify($password, $hash)) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['public_auth'] = 'authenticated';
        $_SESSION['public_auth_at'] = time();
        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['public_auth'], $_SESSION['public_auth_at']);
        session_regenerate_id(true);
    }

    public static function registerFailedAttempt(): void
    {
        $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
        $_SESSION['login_attempts'] = $attempts;
        if ($attempts >= 5) {
            $_SESSION['login_locked_until'] = time() + 900;
        }
    }

    public static function isLocked(): bool
    {
        return (int) ($_SESSION['login_locked_until'] ?? 0) > time();
    }
}
