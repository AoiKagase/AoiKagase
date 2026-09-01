<?php
declare(strict_types=1);

if (!extension_loaded('pdo_sqlite') || !function_exists('proc_open')) {
    fwrite(STDERR, "SKIP: pdo_sqlite and proc_open are required.\n");
    exit(0);
}

$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aoi-good-secret-' . bin2hex(random_bytes(6));
if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Could not create a concurrent Good test directory.');
}
$workerPath = $directory . DIRECTORY_SEPARATOR . 'worker.php';
$startPath = $directory . DIRECTORY_SEPARATOR . 'start.flag';
$secretPath = $directory . DIRECTORY_SEPARATOR . 'good-secret.key';
$servicePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'GoodService.php';
$worker = <<<'PHP'
<?php
declare(strict_types=1);
require $argv[1];
while (!is_file($argv[4])) { usleep(1000); }
$_COOKIE['good_concurrency_test'] = $argv[3];
(new GoodService($argv[2], '', 'good_concurrency_test'))->set('post-a', true);
PHP;
file_put_contents($workerPath, $worker);

$processes = [];
$visitors = [];
$secretHandle = fopen($secretPath, 'c+');
if ($secretHandle === false || !flock($secretHandle, LOCK_EX)) {
    throw new RuntimeException('Could not lock the concurrent Good secret file.');
}
try {
    for ($index = 0; $index < 8; $index++) {
        $databasePath = $directory . DIRECTORY_SEPARATOR . 'goods-' . $index . '.sqlite';
        $visitor = hash('sha256', 'visitor-' . $index);
        $visitors[$databasePath] = $visitor;
        $process = proc_open([PHP_BINARY, $workerPath, $servicePath, $databasePath, $visitor, $startPath], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start a concurrent Good worker.');
        }
        fclose($pipes[0]);
        $processes[] = ['process' => $process, 'stdout' => $pipes[1], 'stderr' => $pipes[2]];
    }
    file_put_contents($startPath, 'start');
    // Keep the initially empty key locked until every worker has had time to
    // read it and block while trying to create it.
    usleep(250000);
    flock($secretHandle, LOCK_UN);
    fclose($secretHandle);
    $secretHandle = null;
    foreach ($processes as $process) {
        $stdout = stream_get_contents($process['stdout']);
        $stderr = stream_get_contents($process['stderr']);
        fclose($process['stdout']);
        fclose($process['stderr']);
        if (proc_close($process['process']) !== 0) {
            throw new RuntimeException('A concurrent Good worker failed: ' . $stdout . $stderr);
        }
    }
    $processes = [];

    $secret = trim((string) file_get_contents($directory . DIRECTORY_SEPARATOR . 'good-secret.key'));
    foreach ($visitors as $databasePath => $visitor) {
        $fingerprint = (string) (new PDO('sqlite:' . $databasePath))->query('SELECT visitor_fingerprint FROM goods')->fetchColumn();
        if (!hash_equals(hash_hmac('sha256', $visitor, $secret), $fingerprint)) {
            throw new RuntimeException('Concurrent Good initialization used inconsistent secrets.');
        }
    }
} finally {
    if (is_resource($secretHandle)) {
        flock($secretHandle, LOCK_UN);
        fclose($secretHandle);
    }
    foreach ($processes as $process) {
        proc_terminate($process['process']);
        fclose($process['stdout']);
        fclose($process['stderr']);
        proc_close($process['process']);
    }
    foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $path) {
        @unlink($path);
    }
    @rmdir($directory);
}

fwrite(STDOUT, "Good secret concurrency smoke test passed.\n");
