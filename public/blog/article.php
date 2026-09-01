<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/BlogRepository.php';
require dirname(__DIR__, 2) . '/app/MarkdownRenderer.php';
require dirname(__DIR__, 2) . '/app/CommentService.php';

$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$repository = new BlogRepository(dirname(__DIR__, 2) . '/content/blog/posts');
$post = $repository->find($slug);

if ($post === null) {
    http_response_code(404);
    render_page('blog-not-found.latte', [
        'pageTitle' => '記事が見つかりません',
        'pageDescription' => '指定されたブログ記事は見つかりませんでした。',
        'pagePath' => '/blog/',
    ]);
    exit;
}

if (!hash_equals($post['permalink'], $slug)) {
    header('Location: /blog/' . $post['permalink'], true, 301);
    exit;
}

$commentsService = comment_service();
try { $comments = $commentsService->approved($post['slug']); $commentsAvailable = $commentsService->available(); } catch (Throwable) { $comments = []; $commentsAvailable = false; }
$goodService = good_service();
try { $goodState = $goodService->state($post['slug']); } catch (Throwable) { $goodState = ['available' => false, 'count' => 0, 'pressed' => false]; }
$commentValues = $commentsService->flash('values') ?: ['name' => '', 'body' => ''];
if (!array_key_exists('parentId', $commentValues)) {
    $replyToInput = $_GET['reply_to'] ?? 0;
    $requestedParentId = is_scalar($replyToInput) ? max(0, (int) $replyToInput) : 0;
    $approvedIds = array_column($comments, 'id');
    $commentValues['parentId'] = in_array($requestedParentId, $approvedIds, true) ? $requestedParentId : 0;
}
render_page('blog-article.latte', [
    'pageTitle' => $post['title'],
    'pageDescription' => $post['summary'] !== '' ? $post['summary'] : $post['title'],
    'pagePath' => '/blog/',
    'canonicalPath' => '/blog/' . $post['permalink'],
    'post' => $post,
    'comments' => $comments,
    'commentCsrf' => $commentsService->csrf(),
    'commentNotice' => $commentsService->flash('notice'),
    'commentValues' => $commentValues,
    'commentsAvailable' => $commentsAvailable,
    'goodState' => $goodState,
    'goodCsrf' => $goodState['available'] ? $goodService->csrf() : '',
    'goodNotice' => $goodService->flash('notice'),
    'goodAction' => '/blog/good.php',
    'articleHtml' => (new MarkdownRenderer())->render($post['body']),
]);
