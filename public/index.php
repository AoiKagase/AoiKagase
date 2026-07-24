<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$runtime = getenv('AOKAGASE_RUNTIME_DIR') ?: dirname(__DIR__) . '/storage';
$secret = getenv('AOKAGASE_COUNTER_SECRET') ?: '';
$counter = (new CounterService(rtrim($runtime, DIRECTORY_SEPARATOR) . '/counter.sqlite', $secret))->record($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', null, $_SERVER['HTTP_USER_AGENT'] ?? null);
render_page('home.latte', ['pageTitle' => 'トップ', 'pageDescription' => 'Aoi Kagaseのソフトウェア、創作活動、運営サービスを紹介する個人ポートフォリオ。', 'pagePath' => '/', 'counter' => $counter]);
