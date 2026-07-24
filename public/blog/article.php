<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/BlogRepository.php';
require dirname(__DIR__, 2) . '/app/MarkdownRenderer.php';

$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$repository = new BlogRepository(dirname(__DIR__, 2) . '/content/blog/posts');
$post = $repository->find($slug);

if ($post === null) {
    http_response_code(404);
    render_page('blog-not-found.latte', [
        'pageTitle' => '記事が見つかりません',
        'pageDescription' => '指定されたブログ記事は見つかりませんでした。',
        'pagePath' => '/blog/',
    ]);
    exit;
}

if (!hash_equals($post['permalink'], $slug)) {
    header('Location: /blog/' . $post['permalink'], true, 301);
    exit;
}

render_page('blog-article.latte', [
    'pageTitle' => $post['title'],
    'pageDescription' => $post['summary'] !== '' ? $post['summary'] : $post['title'],
    'pagePath' => '/blog/',
    'canonicalPath' => '/blog/' . $post['permalink'],
    'post' => $post,
    'articleHtml' => (new MarkdownRenderer())->render($post['body']),
]);
