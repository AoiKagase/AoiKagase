<?php
declare(strict_types=1);

final class AdminAuth
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 900;
    private const LOCK_SECONDS = 900;

    public static function start(): void
    {
        self::requireConfiguredRoute();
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
        if (self::retryAfter() > 0) {
            return false;
        }
        $hash = (string) getenv('AOKAGASE_ADMIN_PASSWORD_HASH');
        if ($hash !== '' && password_verify($password, $hash)) {
            self::clearFailures();
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            return true;
        }
        self::recordFailure();
        return false;
    }
    public static function requireLogin(): void
    {
        if (self::loggedIn()) {
            return;
        }
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (self::safeAdminTarget($requestUri)) {
            $_SESSION['admin_return_to'] = $requestUri;
        }
        header('Location: ' . admin_path(), true, 303);
        exit;
    }
    public static function consumeReturnTarget(): string
    {
        $target = (string) ($_SESSION['admin_return_to'] ?? '');
        unset($_SESSION['admin_return_to']);
        return self::safeAdminTarget($target) ? $target : admin_path('posts.php');
    }
    public static function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
    public static function verifyCsrf(string $token): void
    {
        if (!hash_equals(self::csrf(), $token)) {
            http_response_code(403);
            exit('リクエストを確認できませんでした。前の画面に戻り、もう一度お試しください。');
        }
    }
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parameters = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $parameters['path'], $parameters['domain'], $parameters['secure'], $parameters['httponly']);
        }
        session_destroy();
    }

    public static function retryAfter(): int
    {
        $entry = self::failureEntry();
        return max(0, (int) ($entry['locked_until'] ?? 0) - time());
    }

    private static function requireConfiguredRoute(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        $requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if (!str_starts_with($requestPath, admin_path())) {
            http_response_code(404);
            exit('Not Found');
        }
    }

    private static function safeAdminTarget(string $target): bool
    {
        if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//') || str_contains($target, "\r") || str_contains($target, "\n")) {
            return false;
        }
        if (parse_url($target, PHP_URL_SCHEME) !== null || parse_url($target, PHP_URL_HOST) !== null) {
            return false;
        }
        $path = parse_url($target, PHP_URL_PATH);
        return is_string($path) && str_starts_with($path, admin_path());
    }

    /** @return array{count?: int, first?: int, locked_until?: int} */
    private static function failureEntry(): array
    {
        $entries = self::readFailureStore();
        $entry = $entries[self::clientKey()] ?? [];
        if ((int) ($entry['first'] ?? 0) + self::WINDOW_SECONDS < time() && (int) ($entry['locked_until'] ?? 0) <= time()) {
            return [];
        }
        return is_array($entry) ? $entry : [];
    }

    private static function recordFailure(): void
    {
        self::updateFailureStore(static function (array $entries): array {
            $key = self::clientKey();
            $now = time();
            $entry = is_array($entries[$key] ?? null) ? $entries[$key] : [];
            if ((int) ($entry['first'] ?? 0) + self::WINDOW_SECONDS < $now) {
                $entry = ['count' => 0, 'first' => $now, 'locked_until' => 0];
            }
            $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
            $entry['first'] = (int) ($entry['first'] ?? $now);
            if ($entry['count'] >= self::MAX_ATTEMPTS) {
                $entry['locked_until'] = $now + self::LOCK_SECONDS;
            }
            $entries[$key] = $entry;
            return $entries;
        });
    }

    private static function clearFailures(): void
    {
        self::updateFailureStore(static function (array $entries): array {
            unset($entries[self::clientKey()]);
            return $entries;
        });
    }

    /** @return array<string, array<string, int>> */
    private static function readFailureStore(): array
    {
        $file = self::failureStorePath();
        if (!is_file($file)) {
            return [];
        }
        $handle = fopen($file, 'rb');
        if ($handle === false || !flock($handle, LOCK_SH)) {
            return [];
        }
        $contents = stream_get_contents($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        $decoded = json_decode($contents !== false ? $contents : '', true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @param callable(array<string, array<string, int>>): array<string, array<string, int>> $update */
    private static function updateFailureStore(callable $update): void
    {
        $file = self::failureStorePath();
        $directory = dirname($file);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Admin security storage is not writable.');
        }
        $handle = fopen($file, 'c+');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            throw new RuntimeException('Admin security storage is not writable.');
        }
        $contents = stream_get_contents($handle);
        $entries = json_decode($contents !== false ? $contents : '', true);
        $entries = is_array($entries) ? $entries : [];
        $expiry = time() - self::WINDOW_SECONDS;
        $entries = array_filter($entries, static fn(mixed $entry): bool =>
            is_array($entry) && ((int) ($entry['first'] ?? 0) >= $expiry || (int) ($entry['locked_until'] ?? 0) > time())
        );
        $entries = $update($entries);
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode($entries, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    private static function failureStorePath(): string
    {
        $root = dirname(__DIR__);
        $runtime = (string) (getenv('AOKAGASE_RUNTIME_DIR') ?: $root . '/storage');
        return rtrim($runtime, DIRECTORY_SEPARATOR) . '/admin-login-attempts.json';
    }

    private static function clientKey(): string
    {
        return hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    }
}
