<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/BlogRepository.php';

function assertRss(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$feedFile = dirname(__DIR__) . '/app/BlogRssFeed.php';
assertRss(is_file($feedFile), 'RSS feed generation is not implemented.');
require $feedFile;

$directory = sys_get_temp_dir() . '/blog-rss-' . bin2hex(random_bytes(6));
mkdir($directory, 0700);
try {
    for ($day = 1; $day <= 22; $day++) {
        $date = sprintf('2020-01-%02d', $day);
        file_put_contents($directory . '/post-' . $day . '.md', "---\ntitle: 記事 $day & <更新>\nslug: post-$day\ndate: $date\nsummary: 要約 & <タグ> \"引用\" の記録\n---\n非公開にしたい本文\n");
    }
    file_put_contents($directory . '/draft.md', "---\ntitle: 下書き\nslug: draft\ndate: 2020-02-01\ndraft: true\n---\n秘密\n");
    $future = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
    file_put_contents($directory . '/future.md', "---\ntitle: 予約記事\nslug: future\ndate: $future\n---\n予約本文\n");

    $feed = new BlogRssFeed(new BlogRepository($directory), 'https://example.com/', '制作 & 記録');
    $xml = $feed->render();
    $document = new DOMDocument();
    assertRss($document->loadXML($xml, LIBXML_NONET), 'RSS must be well-formed XML.');
    $xpath = new DOMXPath($document);
    $xpath->registerNamespace('atom', 'http://www.w3.org/2005/Atom');
    assertRss($xpath->evaluate('string(/rss/@version)') === '2.0', 'The feed must use RSS 2.0.');
    assertRss($xpath->evaluate('string(/rss/channel/title)') === '制作 & 記録 | Blog', 'Channel metadata must preserve Japanese and XML characters.');
    assertRss($xpath->evaluate('string(/rss/channel/link)') === 'https://example.com/blog/', 'The channel must link to the public blog URL.');
    assertRss($xpath->evaluate('string(/rss/channel/atom:link/@href)') === 'https://example.com/blog/rss.php', 'The feed must identify its absolute subscription URL.');
    assertRss((int) $xpath->evaluate('count(/rss/channel/item)') === 20, 'RSS must contain only the latest 20 published posts.');
    assertRss($xpath->evaluate('string(/rss/channel/item[1]/title)') === '記事 22 & <更新>', 'Items must be newest first and safely escaped.');
    assertRss($xpath->evaluate('string(/rss/channel/item[20]/title)') === '記事 3 & <更新>', 'Older posts must fall outside the feed limit.');
    assertRss($xpath->evaluate('string(/rss/channel/item[1]/description)') === '要約 & <タグ> "引用" の記録', 'RSS must preserve the summary as text.');
    $url = $xpath->evaluate('string(/rss/channel/item[1]/link)');
    assertRss(preg_match('~\Ahttps://example\.com/blog/2020-01-22-[a-f0-9]{6}\z~', $url) === 1, 'Items must use absolute canonical permalinks.');
    assertRss($xpath->evaluate('string(/rss/channel/item[1]/guid)') === $url, 'The stable permalink must identify each item.');
    assertRss(preg_match('/\AWed, 22 Jan 2020 00:00:00 [+-]\d{4}\z/', $xpath->evaluate('string(/rss/channel/item[1]/pubDate)')) === 1, 'Publication dates must use the RSS date format.');
    foreach (['下書き', '秘密', '予約記事', '予約本文', '非公開にしたい本文'] as $hidden) {
        assertRss(!str_contains($xml, $hidden), 'The feed must exclude unpublished content and full article bodies.');
    }

    foreach (glob($directory . '/*.md') ?: [] as $file) {
        unlink($file);
    }
    assertRss($document->loadXML($feed->render(), LIBXML_NONET), 'An empty blog must still produce valid RSS.');
    assertRss($document->getElementsByTagName('item')->length === 0, 'An empty blog must not invent items.');

    foreach (['', 'javascript:alert(1)', 'https://example.com/path', 'https://user:pass@example.com', "https://example.com\r\nInjected: yes"] as $invalid) {
        $rejected = false;
        try {
            new BlogRssFeed(new BlogRepository($directory), $invalid, 'Blog');
        } catch (InvalidArgumentException) {
            $rejected = true;
        }
        assertRss($rejected, 'Invalid public site URLs must be rejected.');
    }
} finally {
    foreach (glob($directory . '/*.md') ?: [] as $file) {
        unlink($file);
    }
    rmdir($directory);
}

require dirname(__DIR__) . '/vendor/autoload.php';
$html = (new Latte\Engine())->renderToString(dirname(__DIR__) . '/templates/blog-index.latte', [
    'site' => require dirname(__DIR__) . '/app/SiteData.php',
    'pageTitle' => 'Blog',
    'pageDescription' => '制作メモ',
    'pagePath' => '/blog/',
    'assetVersion' => 'test',
    'posts' => [],
]);
$page = new DOMDocument();
assertRss($page->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING), 'The blog page must render.');
$links = new DOMXPath($page);
assertRss($links->query('//head/link[@rel="alternate"][@type="application/rss+xml"][@href="/blog/rss.php"]')->length === 1, 'The blog must advertise its RSS feed to readers.');
assertRss($links->query('//main//a[@href="/blog/rss.php"]')->length === 1, 'The blog must expose a visible subscription link.');

echo "Blog RSS smoke test passed.\n";
