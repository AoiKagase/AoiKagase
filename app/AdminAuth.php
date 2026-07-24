<?php
declare(strict_types=1);

final class AdminAuth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('aokagase_admin');
            session_set_cookie_params(['httponly' => true, 'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), 'samesite' => 'Strict']);
            session_start();
        }
    }
    public static function configured(): bool { return (string) getenv('AOKAGASE_ADMIN_PASSWORD_HASH') !== ''; }
    public static function loggedIn(): bool { return ($_SESSION['admin'] ?? false) === true; }
    public static function login(string $password): bool
    {
        $hash = (string) getenv('AOKAGASE_ADMIN_PASSWORD_HASH');
        if ($hash !== '' && password_verify($password, $hash)) { session_regenerate_id(true); $_SESSION['admin'] = true; return true; }
        return false;
    }
    public static function requireLogin(): void { if (!self::loggedIn()) { header('Location: '.admin_path()); exit; } }
    public static function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
    public static function verifyCsrf(string $token): void { if (!hash_equals(self::csrf(), $token)) { http_response_code(403); exit('Invalid request.'); } }
    public static function logout(): void { $_SESSION = []; session_destroy(); }
}
