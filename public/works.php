<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
render_page('works.latte', ['pageTitle' => 'Works', 'pageDescription' => 'Aoi.Kagaseのソフトウェア、ゲームサーバー拡張、個人制作の一覧。', 'pagePath' => '/works.php']);
