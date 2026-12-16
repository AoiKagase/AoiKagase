<?php
declare(strict_types=1);

final class BlogRssFeed
{
    private readonly string $baseUrl;

    public function __construct(
        private readonly BlogRepository $repository,
        string $publicUrl,
        private readonly string $siteName,
    ) {
        $parts = parse_url($publicUrl);
        if (filter_var($publicUrl, FILTER_VALIDATE_URL) === false
            || $parts === false
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || !in_array($parts['path'] ?? '', ['', '/'], true)
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || preg_match('/[\x00-\x20\x7f]/', $publicUrl)) {
            throw new InvalidArgumentException('AOKAGASE_PUBLIC_URL must be an absolute HTTP(S) site origin.');
        }
        $this->baseUrl = rtrim($publicUrl, '/');
    }

    public function render(): string
    {
        $posts = array_slice($this->repository->published(), 0, 20);
        $blogUrl = $this->baseUrl . '/blog/';
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>' . "\n"
            . '<title>' . self::escape($this->siteName . ' | Blog') . '</title>' . "\n"
            . '<link>' . self::escape($blogUrl) . '</link>' . "\n"
            . '<description>制作メモ、日記、サイトに関する記録。</description>' . "\n"
            . '<language>ja</language>' . "\n"
            . '<atom:link href="' . self::escape($blogUrl . 'rss.php') . '" rel="self" type="application/rss+xml" />' . "\n";
        if ($posts !== []) {
            $xml .= '<lastBuildDate>' . $posts[0]['date']->format(DATE_RSS) . '</lastBuildDate>' . "\n";
        }
        foreach ($posts as $post) {
            $url = self::escape($blogUrl . $post['permalink']);
            $xml .= '<item>' . "\n"
                . '<title>' . self::escape($post['title']) . '</title>' . "\n"
                . '<link>' . $url . '</link>' . "\n"
                . '<guid isPermaLink="true">' . $url . '</guid>' . "\n"
                . '<pubDate>' . $post['date']->format(DATE_RSS) . '</pubDate>' . "\n"
                . '<description>' . self::escape($post['summary']) . '</description>' . "\n"
                . '</item>' . "\n";
        }
        return $xml . '</channel></rss>' . "\n";
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
    }
}
