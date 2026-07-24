<?php
declare(strict_types=1); require dirname(__DIR__,2).'/app/bootstrap.php'; require dirname(__DIR__,2).'/app/AdminAuth.php'; AdminAuth::start(); if(($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST'){AdminAuth::verifyCsrf((string)($_POST['csrf']??''));AdminAuth::logout();} header('Location: '.admin_path());
