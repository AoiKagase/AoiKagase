<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$configuredPath = trim((string) getenv('AOKAGASE_ADMIN_PATH'), '/');
if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,127}\z/', $configuredPath)) {
    fwrite(STDERR, "AOKAGASE_ADMIN_PATH が未設定、または形式が正しくありません。\n");
    exit(1);
}
if (strlen($configuredPath) < 8) {
    fwrite(STDERR, "警告: 管理パスには8文字以上の推測しにくい値を推奨します。変更時はnginx設定も同時に更新してください。\n");
}

$baseUrl = rtrim((string) getenv('AOKAGASE_PUBLIC_URL'), '/');
if ($baseUrl === '') {
    fwrite(STDERR, "AOKAGASE_PUBLIC_URL を設定すると、完全な管理URLを確認できます。\n");
    fwrite(STDOUT, admin_path() . "\n");
} else {
    fwrite(STDOUT, $baseUrl . admin_path() . "\n");
}

$nginxOption = array_search('--nginx', $argv, true);
if ($nginxOption !== false) {
    $nginxFile = (string) ($argv[$nginxOption + 1] ?? '');
    if ($nginxFile === '' || !is_file($nginxFile)) {
        fwrite(STDERR, "--nginx の後に存在するnginx設定ファイルを指定してください。\n");
        exit(1);
    }
    $nginx = (string) file_get_contents($nginxFile);
    if (!str_contains($nginx, '/' . $configuredPath . '/')) {
        fwrite(STDERR, "nginx設定とAOKAGASE_ADMIN_PATHが一致していません。\n");
        exit(1);
    }
    fwrite(STDOUT, "nginx設定との一致を確認しました。\n");
}
