<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
render_page('links.latte', ['pageTitle' => 'Links', 'pageDescription' => 'Aoi.Kagaseが紹介する外部サイトとクリエイターへのリンク。', 'pagePath' => '/links.php']);
