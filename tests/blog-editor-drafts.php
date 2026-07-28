<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/BlogEditor.php';

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aokagase-draft-' . bin2hex(random_bytes(8));
$draftPath = $root . '/content/blog/drafts/draft-test.md';
$legacyDraftPath = $root . '/content/blog/drafts/legacy-draft.md';

try {
    $editor = new BlogEditor($root);
    $editor->save([
        'title' => 'Draft test',
        'slug' => 'draft-test',
        'date' => '2026-07-27',
        'categories' => '',
        'summary' => '',
        'body' => 'draft body',
        'status' => '下書き',
    ]);
    file_put_contents($legacyDraftPath, "---\ntitle: Legacy draft\ndate: 2026-07-26\nslug: legacy-draft\ncategories: \nsummary: legacy body\ndraft: true\\n---\n\nlegacy body\n");
    $drafts = $editor->list();
    $slugs = array_column($drafts, 'slug');
    if (count($drafts) !== 2 || !in_array('draft-test', $slugs, true) || !in_array('legacy-draft', $slugs, true) || array_filter($drafts, static fn(array $draft): bool => $draft['status'] !== '下書き')) {
        throw new RuntimeException('Saved draft was not returned by the editor list.');
    }
    echo "Blog editor draft save/list test passed.\n";
} finally {
    if (is_file($draftPath)) unlink($draftPath);
    if (is_file($legacyDraftPath)) unlink($legacyDraftPath);
    @rmdir(dirname($draftPath));
    @rmdir(dirname(dirname($draftPath)));
    @rmdir(dirname(dirname(dirname($draftPath))));
    @rmdir($root);
}
