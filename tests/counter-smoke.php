<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/CounterService.php';

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "SKIP: pdo_sqlite is required.\n");
    exit(0);
}

$path = tempnam(sys_get_temp_dir(), 'aoi-counter-');
if ($path === false) {
    throw new RuntimeException('Could not create a temporary counter database.');
}
@unlink($path);
$counter = new CounterService($path, 'test-secret');
$day = new DateTimeImmutable('2026-07-22 12:00:00', new DateTimeZone('Asia/Tokyo'));
$first = $counter->record('203.0.113.1', $day);
$repeat = $counter->record('203.0.113.1', $day);
$other = $counter->record('203.0.113.2', $day);
$bot = $counter->record('203.0.113.3', $day, 'Googlebot/2.1');

if ($first['today'] !== 1 || $repeat['today'] !== 1 || $other['today'] !== 2 || $other['total'] !== 2 || $bot['today'] !== 2 || $bot['total'] !== 2) {
    throw new RuntimeException('Counter duplicate handling failed.');
}
$database = file_get_contents($path);
if ($database === false || str_contains($database, '203.0.113.1')) {
    throw new RuntimeException('Raw IP address was stored in the database.');
}
@unlink($path);

$automaticDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aoi-counter-' . bin2hex(random_bytes(6));
if (!mkdir($automaticDirectory, 0700)) {
    throw new RuntimeException('Could not create an automatic-secret counter database.');
}
$automaticPath = $automaticDirectory . DIRECTORY_SEPARATOR . 'counter.sqlite';
$automaticCounter = new CounterService($automaticPath, '');
$automatic = $automaticCounter->record('203.0.113.3', $day);
if (!$automatic['available'] || $automatic['today'] !== 1) {
    throw new RuntimeException('Automatic counter secret handling failed.');
}
@unlink($automaticPath);
@unlink($automaticDirectory . DIRECTORY_SEPARATOR . 'counter-secret.key');
@rmdir($automaticDirectory);
fwrite(STDOUT, "Counter smoke test passed.\n");
