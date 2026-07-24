<?php
declare(strict_types=1); require dirname(__DIR__,2).'/app/bootstrap.php'; require dirname(__DIR__,2).'/app/AdminAuth.php'; AdminAuth::start();
$error=''; if (($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST') { AdminAuth::verifyCsrf((string)($_POST['csrf']??'')); if(AdminAuth::login((string)($_POST['password']??''))){header('Location: '.admin_path('posts.php'));exit;} $error='パスワードが正しくありません。'; }
render_page('admin-login.latte',['pageTitle'=>'Blog Admin','configured'=>AdminAuth::configured(),'error'=>$error,'csrf'=>AdminAuth::csrf(),'adminPath'=>admin_path()]);
