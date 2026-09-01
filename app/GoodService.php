<?php
declare(strict_types=1);

final class GoodService
{
    public function __construct(
        private readonly string $databasePath,
        private readonly string $secret,
        private readonly string $cookieName,
    ) {}

    public function available(): bool
    {
        return extension_loaded('pdo_sqlite');
    }

    public function visitorId(): string
    {
        $existing = $_COOKIE[$this->cookieName] ?? null;
        if (is_string($existing) && preg_match('/\A[a-f0-9]{64}\z/', $existing)) {
            return $existing;
        }

        $visitorId = bin2hex(random_bytes(32));
        $_COOKIE[$this->cookieName] = $visitorId;
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            setcookie($this->cookieName, $visitorId, [
                'expires' => time() + 400 * 86400,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        return $visitorId;
    }

    public function csrf(): string
    {
        $this->startSession();
        return $_SESSION['good_csrf'] ??= bin2hex(random_bytes(32));
    }

    public function verifyCsrf(string $token): bool
    {
        $this->startSession();
        return $token !== '' && hash_equals((string) ($_SESSION['good_csrf'] ?? ''), $token);
    }

    public function flash(string $key, mixed $value = null): mixed
    {
        $this->startSession();
        if (func_num_args() === 2) {
            $_SESSION['good_flash'][$key] = $value;
            return null;
        }
        $value = $_SESSION['good_flash'][$key] ?? null;
        unset($_SESSION['good_flash'][$key]);
        return $value;
    }

    /** @return array{available:bool,count:int,pressed:bool} */
    public function state(string $slug): array
    {
        if (!$this->available()) {
            return ['available' => false, 'count' => 0, 'pressed' => false];
        }
        $pdo = $this->pdo();
        $fingerprint = $this->fingerprint($this->visitorId());
        $count = $pdo->prepare('SELECT COUNT(*) FROM goods WHERE post_slug=:slug');
        $count->execute([':slug' => $slug]);
        $pressed = $pdo->prepare('SELECT 1 FROM goods WHERE post_slug=:slug AND visitor_fingerprint=:fingerprint');
        $pressed->execute([':slug' => $slug, ':fingerprint' => $fingerprint]);
        return ['available' => true, 'count' => (int) $count->fetchColumn(), 'pressed' => (bool) $pressed->fetchColumn()];
    }

    /** @return array{available:bool,count:int,pressed:bool} */
    public function set(string $slug, bool $active): array
    {
        if (!$this->available()) {
            throw new RuntimeException('Good storage is unavailable.');
        }
        $pdo = $this->pdo();
        $fingerprint = $this->fingerprint($this->visitorId());
        $pdo->beginTransaction();
        try {
            if ($active) {
                $insert = $pdo->prepare('INSERT OR IGNORE INTO goods (post_slug,visitor_fingerprint,created_at) VALUES (:slug,:fingerprint,:created)');
                $insert->execute([
                    ':slug' => $slug,
                    ':fingerprint' => $fingerprint,
                    ':created' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo')))->format(DATE_ATOM),
                ]);
            } else {
                $delete = $pdo->prepare('DELETE FROM goods WHERE post_slug=:slug AND visitor_fingerprint=:fingerprint');
                $delete->execute([':slug' => $slug, ':fingerprint' => $fingerprint]);
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
        return $this->state($slug);
    }

    private function pdo(): PDO
    {
        $directory = dirname($this->databasePath);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Good storage is not writable.');
        }
        $pdo = new PDO('sqlite:' . $this->databasePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('PRAGMA busy_timeout=3000');
        $pdo->exec('CREATE TABLE IF NOT EXISTS goods (post_slug TEXT NOT NULL, visitor_fingerprint TEXT NOT NULL, created_at TEXT NOT NULL, PRIMARY KEY (post_slug, visitor_fingerprint))');
        return $pdo;
    }

    private function startSession(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        session_name('blog_system_comments');
        session_set_cookie_params([
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    private function fingerprint(string $visitorId): string
    {
        return hash_hmac('sha256', $visitorId, $this->secretValue());
    }

    private function secretValue(): string
    {
        if ($this->secret !== '') {
            return $this->secret;
        }
        $path = dirname($this->databasePath) . DIRECTORY_SEPARATOR . 'good-secret.key';
        $handle = @fopen($path, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Good secret cannot be stored.');
        }
        try {
            if (!@flock($handle, LOCK_EX) || !@rewind($handle)) {
                throw new RuntimeException('Good secret cannot be stored.');
            }
            $contents = @stream_get_contents($handle);
            if ($contents === false) {
                throw new RuntimeException('Good secret cannot be read.');
            }
            $secret = trim($contents);
            if ($secret === '') {
                $secret = bin2hex(random_bytes(32));
                $serialized = $secret . "\n";
                if (!@ftruncate($handle, 0)
                    || !@rewind($handle)
                    || @fwrite($handle, $serialized) !== strlen($serialized)
                    || !@fflush($handle)) {
                    throw new RuntimeException('Good secret cannot be stored.');
                }
                @chmod($path, 0600);
            }
            return $secret;
        } finally {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }
    }
}
