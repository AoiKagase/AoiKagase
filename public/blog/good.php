<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/BlogRepository.php';

$json = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

/** @param array<string,mixed> $payload */
function good_response(bool $json, int $status, array $payload, ?string $location = null): never
{
    if ($json) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    if ($location === null) {
        http_response_code($status);
        header('Content-Type: text/plain; charset=UTF-8');
        echo (string) ($payload['message'] ?? 'リクエストを処理できませんでした。');
        exit;
    }
    good_service()->flash('notice', (string) ($payload['message'] ?? ''));
    header('Location: ' . $location, true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    good_response($json, 405, ['ok' => false, 'message' => 'POSTで送信してください。']);
}

$slug = is_string($_POST['slug'] ?? null) ? $_POST['slug'] : '';
$post = (new BlogRepository(dirname(__DIR__, 2) . '/content/blog/posts'))->find($slug);
if ($post === null) {
    good_response($json, 404, ['ok' => false, 'message' => '記事が見つかりません。']);
}
$location = '/blog/' . $post['permalink'] . '#good';
$service = good_service();
if (!$service->verifyCsrf(is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '')) {
    good_response($json, 403, ['ok' => false, 'message' => '送信を確認できませんでした。ページを再読み込みして再試行してください。'], $location);
}
$activeInput = $_POST['active'] ?? null;
if ($activeInput !== '0' && $activeInput !== '1') {
    good_response($json, 422, ['ok' => false, 'message' => 'Goodの状態を確認できませんでした。'], $location);
}
try {
    $state = $service->set($post['slug'], $activeInput === '1');
    good_response($json, 200, ['ok' => true] + $state + ['message' => $state['pressed'] ? 'Goodを付けました。' : 'Goodを取り消しました。'], $location);
} catch (Throwable) {
    good_response($json, 503, ['ok' => false, 'message' => 'Good機能は現在利用できません。時間をおいて再試行してください。'], $location);
}
