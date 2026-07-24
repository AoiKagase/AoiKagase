<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this script from the command line.\n");
    exit(1);
}

$source = $argv[1] ?? dirname(__DIR__) . '/all.dat';
$runtime = getenv('AOKAGASE_RUNTIME_DIR') ?: dirname(__DIR__) . '/storage';
$secret = getenv('AOKAGASE_COUNTER_SECRET') ?: '';
if (!is_file($source)) {
    fwrite(STDERR, "Pass an existing all.dat path.\n");
    exit(1);
}

$lines = file($source, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
$lastLine = end($lines);
$columns = is_string($lastLine) ? str_getcsv($lastLine) : [];
$total = isset($columns[3]) && ctype_digit($columns[3]) ? (int) $columns[3] : null;
if ($total === null) {
    fwrite(STDERR, "Could not read the legacy total. No data was changed.\n");
    exit(1);
}

require dirname(__DIR__) . '/app/CounterService.php';
(new CounterService(rtrim($runtime, DIRECTORY_SEPARATOR) . '/counter.sqlite', $secret))->seedTotal($total);
fwrite(STDOUT, "Migrated total: {$total}\n");
