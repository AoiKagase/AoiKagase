<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
render_page('about.latte', ['pageTitle' => 'About', 'pageDescription' => 'Aoi Kagaseのプロフィール、技術領域、利用しているマシン。', 'pagePath' => '/about.php']);
