<?php
declare(strict_types=1);

final class CounterService
{
    private const BLOCKED_USER_AGENT_FRAGMENTS = [
        'bot',
        'crawler',
        'spider',
        'archiver',
        'transcoder',
        'slurp',
        'search',
        'seek',
        'python',
        'java',
        'libwww',
        'curl',
        'wget',
        'Better Stack Better Uptime Bot',
    ];

    public function __construct(private readonly string $databasePath, private readonly string $secret)
    {
    }

    /** @return array{available: bool, today: int, yesterday: int, total: int} */
    public function record(string $ipAddress, ?DateTimeImmutable $now = null, ?string $userAgent = null): array
    {
        if (!extension_loaded('pdo_sqlite')) {
            return ['available' => false, 'today' => 0, 'yesterday' => 0, 'total' => 0];
        }

        $directory = dirname($this->databasePath);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            return ['available' => false, 'today' => 0, 'yesterday' => 0, 'total' => 0];
        }

        $secret = $this->secret !== '' ? $this->secret : $this->loadOrCreateSecret($directory);
        if ($secret === '') {
            return ['available' => false, 'today' => 0, 'yesterday' => 0, 'total' => 0];
        }

        $pdo = new PDO('sqlite:' . $this->databasePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->initialize($pdo);
        $now ??= new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'));
        $day = $now->format('Y-m-d');
        $yesterday = $now->modify('-1 day')->format('Y-m-d');
        if ($this->isBlockedUserAgent($userAgent)) {
            return [
                'available' => true,
                'today' => $this->daily($pdo, $day),
                'yesterday' => $this->daily($pdo, $yesterday),
                'total' => (int) $pdo->query('SELECT total FROM counter_totals WHERE id = 1')->fetchColumn(),
            ];
        }
        $fingerprint = hash_hmac('sha256', $day . '|' . $ipAddress, $secret);

        $pdo->exec('BEGIN IMMEDIATE TRANSACTION');
        try {
            $seen = $pdo->prepare('INSERT OR IGNORE INTO counter_seen (day, fingerprint) VALUES (:day, :fingerprint)');
            $seen->execute([':day' => $day, ':fingerprint' => $fingerprint]);
            if ($seen->rowCount() === 1) {
                $pdo->prepare('INSERT INTO counter_daily (day, visits) VALUES (:day, 1) ON CONFLICT(day) DO UPDATE SET visits = visits + 1')->execute([':day' => $day]);
                $pdo->exec('UPDATE counter_totals SET total = total + 1 WHERE id = 1');
            }
            $pdo->prepare('DELETE FROM counter_seen WHERE day < :expiry')->execute([':expiry' => $now->modify('-2 days')->format('Y-m-d')]);
            $today = $this->daily($pdo, $day);
            $yesterdayTotal = $this->daily($pdo, $yesterday);
            $total = (int) $pdo->query('SELECT total FROM counter_totals WHERE id = 1')->fetchColumn();
            $pdo->exec('COMMIT');
            return ['available' => true, 'today' => $today, 'yesterday' => $yesterdayTotal, 'total' => $total];
        } catch (Throwable $error) {
            try {
                $pdo->exec('ROLLBACK');
            } catch (Throwable) {
                // The transaction may already have completed.
            }
            throw $error;
        }
    }

    public function seedTotal(int $total): void
    {
        $directory = dirname($this->databasePath);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Counter database directory is not writable.');
        }
        $pdo = new PDO('sqlite:' . $this->databasePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->initialize($pdo);
        $pdo->prepare('UPDATE counter_totals SET total = :total WHERE id = 1')->execute([':total' => max(0, $total)]);
    }

    private function initialize(PDO $pdo): void
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS counter_totals (id INTEGER PRIMARY KEY CHECK (id = 1), total INTEGER NOT NULL DEFAULT 0)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS counter_daily (day TEXT PRIMARY KEY, visits INTEGER NOT NULL DEFAULT 0)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS counter_seen (day TEXT NOT NULL, fingerprint TEXT NOT NULL, PRIMARY KEY (day, fingerprint))');
        $pdo->exec('INSERT OR IGNORE INTO counter_totals (id, total) VALUES (1, 0)');
    }

    private function daily(PDO $pdo, string $day): int
    {
        $statement = $pdo->prepare('SELECT visits FROM counter_daily WHERE day = :day');
        $statement->execute([':day' => $day]);
        return (int) ($statement->fetchColumn() ?: 0);
    }

    private function isBlockedUserAgent(?string $userAgent): bool
    {
        if ($userAgent === null || $userAgent === '') {
            return false;
        }

        foreach (self::BLOCKED_USER_AGENT_FRAGMENTS as $fragment) {
            if (stripos($userAgent, $fragment) !== false) {
                return true;
            }
        }

        return false;
    }

    private function loadOrCreateSecret(string $directory): string
    {
        $path = $directory . DIRECTORY_SEPARATOR . 'counter-secret.key';
        $existing = @file_get_contents($path);
        if (is_string($existing) && trim($existing) !== '') {
            return trim($existing);
        }

        try {
            $secret = bin2hex(random_bytes(32));
        } catch (Throwable) {
            return '';
        }

        $temporaryPath = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($temporaryPath, $secret . PHP_EOL, LOCK_EX) === false) {
            return '';
        }
        @chmod($temporaryPath, 0600);
        if (@rename($temporaryPath, $path)) {
            return $secret;
        }
        @unlink($temporaryPath);

        $existing = @file_get_contents($path);
        return is_string($existing) ? trim($existing) : '';
    }
}
