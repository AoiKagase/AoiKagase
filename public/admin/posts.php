<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/AdminAuth.php';
require dirname(__DIR__, 2) . '/app/BlogEditor.php';
require dirname(__DIR__, 2) . '/app/CommentService.php';

AdminAuth::start();
AdminAuth::requireLogin();

$posts = (new BlogEditor(dirname(__DIR__, 2)))->list();
$drafts = array_values(array_filter($posts, static fn (array $post): bool => $post['status'] === '下書き'));
$published = array_values(array_filter($posts, static fn (array $post): bool => $post['status'] === '公開'));
$notice = match (is_string($_GET['saved'] ?? null) ? $_GET['saved'] : '') {
    'draft' => '下書きを保存しました。「編集を続ける」から再開できます。',
    'published' => '記事を公開しました。',
    default => '',
};

render_page('admin-posts.latte', [
    'pageTitle' => '記事管理',
    'drafts' => $drafts,
    'published' => $published,
    'notice' => $notice,
    'pendingComments' => comment_service()->pendingCount(),
    'csrf' => AdminAuth::csrf(),
    'adminPath' => admin_path(),
]);
