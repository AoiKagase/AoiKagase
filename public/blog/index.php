<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/BlogRepository.php';

$repository = new BlogRepository(dirname(__DIR__, 2) . '/content/blog/posts');
render_page('blog-index.latte', [
    'pageTitle' => 'Blog',
    'pageDescription' => 'Aoi Kagaseの制作メモ、日記、サイト更新に関する記録。',
    'pagePath' => '/blog/',
    'posts' => $repository->published(),
]);
