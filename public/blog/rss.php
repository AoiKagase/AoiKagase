<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/BlogRepository.php';
require dirname(__DIR__, 2) . '/app/BlogRssFeed.php';

try {
    $feed = new BlogRssFeed(
        new BlogRepository(dirname(__DIR__, 2) . '/content/blog/posts'),
        (string) getenv('AOKAGASE_PUBLIC_URL'),
        site_data()['siteName'],
    );
} catch (InvalidArgumentException) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store');
    echo "RSSの公開URLが未設定、または形式が正しくありません。\n";
    exit;
}

header('Content-Type: application/rss+xml; charset=UTF-8');
echo $feed->render();
