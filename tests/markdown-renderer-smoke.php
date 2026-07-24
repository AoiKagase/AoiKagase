<?php
declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';
require dirname(__DIR__).'/app/MarkdownRenderer.php';

$html=(new MarkdownRenderer())->render('![設定画面](/uploads/blog/2016/01/20140911-wp_20140911_001.webp)');
foreach (['alt="設定画面"','loading="lazy"','decoding="async"','width="1296"','height="728"'] as $expected) {
    if (!str_contains($html,$expected)) throw new RuntimeException("Missing expected image attribute: $expected");
}

echo "Markdown renderer smoke test passed.\n";
