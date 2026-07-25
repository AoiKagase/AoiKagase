<?php
declare(strict_types=1); require dirname(__DIR__,2).'/app/bootstrap.php'; require dirname(__DIR__,2).'/app/AdminAuth.php'; AdminAuth::start();
$error=''; if (AdminAuth::loggedIn()) { header('Location: '.AdminAuth::consumeReturnTarget(),true,303); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST') {
    AdminAuth::verifyCsrf((string)($_POST['csrf']??''));
    try {
        $retryAfter=AdminAuth::retryAfter();
        if($retryAfter>0){$error='ログイン試行が続いたため、一時的に受け付けを停止しています。約'.max(1,(int)ceil($retryAfter/60)).'分後にもう一度お試しください。';}
        elseif(AdminAuth::login((string)($_POST['password']??''))){header('Location: '.AdminAuth::consumeReturnTarget(),true,303);exit;}
        else{$retryAfter=AdminAuth::retryAfter();$error=$retryAfter>0?'ログイン試行が続いたため、一時的に受け付けを停止しました。15分後にもう一度お試しください。':'パスワードが一致しません。入力内容を確認して、もう一度お試しください。';}
    } catch (RuntimeException) {
        http_response_code(503);
        $error='現在ログイン処理を利用できません。時間をおいてもう一度お試しください。';
    }
}
render_page('admin-login.latte',['pageTitle'=>'ブログ管理にログイン','configured'=>AdminAuth::configured(),'error'=>$error,'csrf'=>AdminAuth::csrf(),'adminPath'=>admin_path()]);
