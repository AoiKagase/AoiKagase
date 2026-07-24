<?php
declare(strict_types=1);

final class BlogRepository
{
    public function __construct(private readonly string $postsDirectory)
    {
    }

    /** @return list<array{title: string, slug: string, permalink: string, date: DateTimeImmutable, categories: list<string>, summary: string, body: string}> */
    public function published(): array
    {
        $posts = [];
        foreach (glob($this->postsDirectory . '/*.md') ?: [] as $path) {
            $post = $this->read($path);
            if ($post !== null && $post['date'] <= new DateTimeImmutable('today')) {
                $posts[] = $post;
            }
        }

        usort($posts, static fn (array $left, array $right): int => $right['date'] <=> $left['date']);
        return $posts;
    }

    /** @return array{title: string, slug: string, permalink: string, date: DateTimeImmutable, categories: list<string>, summary: string, body: string}|null */
    public function find(string $identifier): ?array
    {
        if (!preg_match('/\A[a-z0-9-]+\z/', $identifier)) {
            return null;
        }

        $post = $this->read($this->postsDirectory . '/' . $identifier . '.md');
        if ($post !== null && $post['date'] <= new DateTimeImmutable('today')) return $post;
        foreach (glob($this->postsDirectory . '/*.md') ?: [] as $path) {
            $post = $this->read($path);
            if ($post !== null && $post['date'] <= new DateTimeImmutable('today') && hash_equals($post['permalink'], $identifier)) return $post;
        }
        return null;
    }

    /** @return array{title: string, slug: string, permalink: string, date: DateTimeImmutable, categories: list<string>, summary: string, body: string}|null */
    private function read(string $path): ?array
    {
        if (!is_file($path) || ($source = file_get_contents($path)) === false) {
            return null;
        }

        if (!preg_match('/\A---\R(?<meta>[\s\S]*?)\R---\R?(?<body>[\s\S]*)\z/', $source, $matches)) {
            return null;
        }

        $meta = $this->frontMatter($matches['meta']);
        $date = isset($meta['date']) ? DateTimeImmutable::createFromFormat('!Y-m-d', $meta['date']) : false;
        if ($date === false || ($meta['draft'] ?? '') === 'true') {
            return null;
        }

        $slug = $meta['slug'] ?? pathinfo($path, PATHINFO_FILENAME);
        if (!preg_match('/\A[a-z0-9-]+\z/', $slug) || empty($meta['title'])) {
            return null;
        }

        return [
            'title' => $meta['title'],
            'slug' => $slug,
            'permalink' => $date->format('Y-m-d') . '-' . substr(hash('sha256', $slug), 0, 6),
            'date' => $date,
            'categories' => isset($meta['categories']) && $meta['categories'] !== '' ? array_values(array_filter(array_map('trim', explode(',', $meta['categories'])))) : [],
            'summary' => $meta['summary'] ?? '',
            'body' => $matches['body'],
        ];
    }

    /** @return array<string, string> */
    private function frontMatter(string $source): array
    {
        $meta = [];
        foreach (preg_split('/\R/u', $source) ?: [] as $line) {
            if (preg_match('/\A([a-z]+):\h*(.*?)\h*\z/u', $line, $match)) {
                $meta[$match[1]] = trim($match[2], " \t\"'");
            }
        }
        return $meta;
    }
}
