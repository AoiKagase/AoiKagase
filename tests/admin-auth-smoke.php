<?php
declare(strict_types=1);

$runtime = sys_get_temp_dir() . '/aokagase-admin-auth-' . bin2hex(random_bytes(6));
mkdir($runtime, 0770, true);
putenv('AOKAGASE_ADMIN_PATH=test-admin-route');
putenv('AOKAGASE_RUNTIME_DIR=' . $runtime);
putenv('AOKAGASE_ADMIN_PASSWORD_HASH=' . password_hash('correct-password', PASSWORD_DEFAULT));
$_SERVER['REMOTE_ADDR'] = '192.0.2.10';

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/AdminAuth.php';
AdminAuth::start();

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

for ($attempt = 1; $attempt <= 4; $attempt++) {
    expect(AdminAuth::login('wrong-password') === false, 'Wrong password was accepted.');
    expect(AdminAuth::retryAfter() === 0, 'Login was locked too early.');
}
expect(AdminAuth::login('wrong-password') === false, 'Wrong password was accepted.');
expect(AdminAuth::retryAfter() > 0, 'Fifth failure did not lock login.');
expect(AdminAuth::login('correct-password') === false, 'Lock was bypassed with a correct password.');

$_SESSION['admin_return_to'] = '/test-admin-route/comments.php?filter=pending';
expect(AdminAuth::consumeReturnTarget() === '/test-admin-route/comments.php?filter=pending', 'Safe return target was lost.');
$_SESSION['admin_return_to'] = 'https://example.invalid/test-admin-route/comments.php';
expect(AdminAuth::consumeReturnTarget() === '/test-admin-route/posts.php', 'External return target was accepted.');

@unlink($runtime . '/admin-login-attempts.json');
@rmdir($runtime);
echo "admin auth smoke: ok\n";
