<?php
declare(strict_types=1); require dirname(__DIR__,2).'/app/bootstrap.php'; require dirname(__DIR__,2).'/app/AdminAuth.php'; require dirname(__DIR__,2).'/app/BlogEditor.php'; AdminAuth::start(); AdminAuth::requireLogin();
render_page('admin-posts.latte',['pageTitle'=>'記事管理','posts'=>(new BlogEditor(dirname(__DIR__,2)))->list(),'csrf'=>AdminAuth::csrf(),'adminPath'=>admin_path()]);
