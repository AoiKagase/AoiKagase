<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/GoodService.php';

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "SKIP: pdo_sqlite is required.\n");
    exit(0);
}

$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aoi-good-' . bin2hex(random_bytes(6));
if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Could not create a temporary Good directory.');
}

$databasePath = $directory . DIRECTORY_SEPARATOR . 'goods.sqlite';
$cookieName = 'aokagase_good_test';
$visitorA = str_repeat('a', 64);
$visitorB = str_repeat('b', 64);

try {
    $service = new GoodService($databasePath, 'test-secret', $cookieName);

    $_COOKIE[$cookieName] = $visitorA;
    $initial = $service->state('post-a');
    if ($initial !== ['available' => true, 'count' => 0, 'pressed' => false]) {
        throw new RuntimeException('A new article did not start at zero Good votes.');
    }

    $first = $service->set('post-a', true);
    $repeat = $service->set('post-a', true);
    if ($first['count'] !== 1 || !$first['pressed'] || $repeat !== $first) {
        throw new RuntimeException('Setting the same Good state was not idempotent.');
    }

    $_COOKIE[$cookieName] = $visitorB;
    $secondVisitor = $service->set('post-a', true);
    if ($secondVisitor['count'] !== 2 || !$secondVisitor['pressed']) {
        throw new RuntimeException('A second visitor did not add one Good vote.');
    }

    $otherPost = $service->state('post-b');
    if ($otherPost['count'] !== 0 || $otherPost['pressed']) {
        throw new RuntimeException('Good votes leaked between article slugs.');
    }

    $_COOKIE[$cookieName] = $visitorA;
    $removed = $service->set('post-a', false);
    $removedAgain = $service->set('post-a', false);
    if ($removed['count'] !== 1 || $removed['pressed'] || $removedAgain !== $removed) {
        throw new RuntimeException('Removing the same Good state was not idempotent.');
    }

    $database = file_get_contents($databasePath);
    if ($database === false || str_contains($database, $visitorA) || str_contains($database, $visitorB)) {
        throw new RuntimeException('A raw visitor cookie was stored in the Good database.');
    }

    unset($_COOKIE[$cookieName]);
    $generatedVisitor = $service->visitorId();
    if (!preg_match('/\A[a-f0-9]{64}\z/', $generatedVisitor) || ($_COOKIE[$cookieName] ?? '') !== $generatedVisitor) {
        throw new RuntimeException('A valid anonymous visitor cookie was not generated.');
    }

    $automaticDirectory = $directory . DIRECTORY_SEPARATOR . 'automatic';
    $automaticService = new GoodService($automaticDirectory . DIRECTORY_SEPARATOR . 'goods.sqlite', '', $cookieName);
    $_COOKIE[$cookieName] = $visitorA;
    $automaticService->set('post-a', true);
    $secretPath = $automaticDirectory . DIRECTORY_SEPARATOR . 'good-secret.key';
    if (!is_file($secretPath) || trim((string) file_get_contents($secretPath)) === '') {
        throw new RuntimeException('The automatic Good secret was not generated.');
    }
} finally {
    foreach ([$directory . DIRECTORY_SEPARATOR . 'automatic' . DIRECTORY_SEPARATOR . 'goods.sqlite', $directory . DIRECTORY_SEPARATOR . 'automatic' . DIRECTORY_SEPARATOR . 'good-secret.key', $databasePath] as $path) {
        if (is_file($path)) {
            @unlink($path);
        }
    }
    @rmdir($directory . DIRECTORY_SEPARATOR . 'automatic');
    @rmdir($directory);
    unset($_COOKIE[$cookieName]);
}

fwrite(STDOUT, "Good service smoke test passed.\n");
