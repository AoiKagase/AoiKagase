<?php
declare(strict_types=1);

use League\HTMLToMarkdown\HtmlConverter;

require dirname(__DIR__) . '/vendor/autoload.php';

if ($argc !== 2) {
    fwrite(STDERR, "Usage: php bin/import-wordpress.php path\\to\\wordpress.xml\n");
    exit(1);
}

$xmlPath = $argv[1];
if (!is_file($xmlPath)) {
    fwrite(STDERR, "XML file not found: {$xmlPath}\n");
    exit(1);
}

libxml_use_internal_errors(true);
$xml = simplexml_load_file($xmlPath, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
if ($xml === false) {
    fwrite(STDERR, "The file is not a valid WordPress export XML.\n");
    exit(1);
}

$root = dirname(__DIR__);
$publishedDirectory = $root . '/content/blog/posts';
$draftDirectory = $root . '/content/blog/drafts';
$commentsDirectory = $root . '/content/blog/comments';
$importsDirectory = $root . '/content/blog/imports';
foreach ([$publishedDirectory, $draftDirectory, $commentsDirectory, $importsDirectory] as $directory) {
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException("Could not create {$directory}");
    }
}

$converter = new HtmlConverter(['strip_tags' => true]);
$usedSlugs = [];
$published = 0;
$drafts = 0;
$comments = 0;
$mediaUrls = [];

foreach ($xml->channel->item as $item) {
    $wp = $item->children('wp', true);
    $content = $item->children('content', true);
    if ((string) $wp->post_type !== 'post') {
        continue;
    }

    $status = (string) $wp->status;
    if (!in_array($status, ['publish', 'future', 'draft', 'pending', 'private'], true)) {
        continue;
    }

    $postId = (string) $wp->post_id;
    $slug = strtolower(trim((string) $wp->post_name));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug) ?: '';
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'post-' . $postId;
    }
    $baseSlug = $slug;
    $suffix = 2;
    while (isset($usedSlugs[$slug])) {
        $slug = $baseSlug . '-' . $suffix++;
    }
    $usedSlugs[$slug] = true;

    $title = single_line((string) $item->title);
    if ($title === '') {
        $title = 'Untitled post ' . $postId;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', (string) $wp->post_date) ?: new DateTimeImmutable((string) $item->pubDate);
    $html = remove_wordpress_shortcodes((string) $content->encoded);
    $markdown = relink_local_images(wordpress_html_to_markdown($html, $converter), $root . '/public/uploads/blog');
    $excerpt = (string) $item->children('excerpt', true)->encoded;
    $summary = single_line(strip_tags($excerpt));
    if ($summary === '') {
        $summary = mb_strimwidth(single_line(strip_tags($html)), 0, 150, '...', 'UTF-8');
    }

    $categories = [];
    foreach ($item->category as $category) {
        if ((string) $category['domain'] === 'category') {
            $name = single_line((string) $category);
            if ($name !== '') {
                $categories[$name] = true;
            }
        }
    }

    if (preg_match_all('/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $html, $matches)) {
        foreach ($matches[1] as $url) {
            $mediaUrls[$url] = true;
        }
    }

    $frontMatter = [
        'title: ' . $title,
        'date: ' . $date->format('Y-m-d'),
        'slug: ' . $slug,
        'categories: ' . implode(', ', array_keys($categories)),
        'summary: ' . $summary,
    ];
    if ($status !== 'publish') {
        $frontMatter[] = 'draft: true';
    }
    $document = "---\n" . implode("\n", $frontMatter) . "\n---\n\n" . $markdown . "\n";
    $directory = $status === 'publish' ? $publishedDirectory : $draftDirectory;
    file_put_contents($directory . '/' . $slug . '.md', $document);
    $status === 'publish' ? $published++ : $drafts++;

    $archivedComments = [];
    foreach ($wp->comment as $comment) {
        if ((string) $comment->comment_approved !== '1') {
            continue;
        }
        $archivedComments[] = [
            'author' => single_line((string) $comment->comment_author),
            'date' => (string) $comment->comment_date,
            'content' => trim((string) $comment->comment_content),
        ];
    }
    if ($archivedComments !== []) {
        file_put_contents(
            $commentsDirectory . '/' . $slug . '.json',
            json_encode($archivedComments, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n",
        );
        $comments += count($archivedComments);
    }
}

ksort($mediaUrls);
file_put_contents($importsDirectory . '/media-urls.txt', implode("\n", array_keys($mediaUrls)) . (count($mediaUrls) ? "\n" : ''));
printf("Imported %d published posts and %d non-public posts. Archived %d approved comments and found %d image URLs.\n", $published, $drafts, $comments, count($mediaUrls));

function single_line(string $value): string
{
    return trim((string) preg_replace('/\s+/u', ' ', $value));
}

function remove_wordpress_shortcodes(string $html): string
{
    $html = preg_replace('/<!--more(?:\s[^>]*)?-->/i', '', $html) ?? $html;
    return preg_replace('/\[wordpress_file_upload\b[^\]]*\]/i', '', $html) ?? $html;
}

function wordpress_html_to_markdown(string $html, HtmlConverter $converter): string
{
    $html = str_replace(["\r\n", "\r"], "\n", trim($html));
    return normalize_markdown_headings(trim($converter->convert(wordpress_autop_html($html))));
}

function wordpress_autop_html(string $html): string
{
    // Classic Editor often used a one-cell table as a code block. Convert it
    // before paragraph processing so its line structure survives Markdown.
    $html = preg_replace_callback(
        '~<table\b[^>]*>\s*<tr\b[^>]*>\s*<td\b[^>]*>(.*?)</td>\s*</tr>\s*</table>~is',
        static function (array $match): string {
            $code = html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return '<pre><code>' . htmlspecialchars(trim($code), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        },
        $html,
    ) ?? $html;

    $blocks = '(?:address|article|aside|blockquote|caption|div|dl|dt|dd|figure|figcaption|footer|form|h[1-6]|header|hr|li|main|nav|ol|p|pre|section|table|tbody|td|tfoot|th|thead|tr|ul)';
    $html = preg_replace('~<br\s*/?>\s*\n~i', "\n", $html) ?? $html;
    $html = preg_replace('~(<' . $blocks . '\b[^>]*>)~i', "\n\n$1", $html) ?? $html;
    $html = preg_replace('~(</' . $blocks . '>)~i', "$1\n\n", $html) ?? $html;
    $html = preg_replace("/\n{3,}/", "\n\n", $html) ?? $html;

    $paragraphs = [];
    foreach (preg_split('/\n\s*\n/', $html) ?: [] as $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph === '') {
            continue;
        }
        if (preg_match('~\A<' . $blocks . '\b~i', $paragraph)) {
            $paragraphs[] = $paragraph;
            continue;
        }
        $paragraphs[] = '<p>' . str_replace("\n", "<br />\n", $paragraph) . '</p>';
    }

    return implode("\n", $paragraphs);
}

function normalize_markdown_headings(string $markdown): string
{
    $lines = preg_split('/\R/u', $markdown) ?: [];
    $normalized = [];
    $inFence = false;

    for ($index = 0, $total = count($lines); $index < $total; $index++) {
        $line = $lines[$index];
        if (preg_match('/^\s*```/', $line)) {
            $inFence = !$inFence;
        }

        if (!$inFence && $index + 1 < $total && trim($line) !== '' && preg_match('/^\s*([=-]+)\s*$/', $lines[$index + 1], $match)) {
            $normalized[] = ($match[1][0] === '=' ? '# ' : '## ') . trim($line);
            $index++;
            continue;
        }
        $normalized[] = $line;
    }

    return implode("\n", $normalized);
}

function relink_local_images(string $markdown, string $uploadsDirectory): string
{
    return preg_replace_callback(
        '~https?://aokaga\.dip\.jp/wordpress/wp-content/uploads/([^\s)]+)~i',
        static function (array $match) use ($uploadsDirectory): string {
            $relative = rawurldecode($match[1]);
            $original = preg_replace('/-\d+x\d+(?=\.[^.]+$)/', '', $relative) ?? $relative;
            return is_file($uploadsDirectory . '/' . $original) ? '/uploads/blog/' . $original : $match[0];
        },
        $markdown,
    ) ?? $markdown;
}
