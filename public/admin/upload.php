<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/bootstrap.php'; require dirname(__DIR__,2).'/app/AdminAuth.php'; require dirname(__DIR__,2).'/app/BlogUploadService.php';
AdminAuth::start(); AdminAuth::requireLogin(); AdminAuth::verifyCsrf((string)($_POST['csrf']??'')); header('Content-Type: application/json; charset=UTF-8');
try { echo json_encode(['ok'=>true]+(new BlogUploadService(dirname(__DIR__,2)))->store($_FILES['file']??[],(string)($_POST['alt']??'')),JSON_UNESCAPED_UNICODE); } catch (InvalidArgumentException $e) { http_response_code(422); echo json_encode(['ok'=>false,'message'=>$e->getMessage()],JSON_UNESCAPED_UNICODE); } catch (Throwable $e) { http_response_code(500); echo json_encode(['ok'=>false,'message'=>'アップロードに失敗しました。'],JSON_UNESCAPED_UNICODE); }
