<?php
declare(strict_types=1);

require dirname(__DIR__).'/app/BlogRepository.php';

$repository=new BlogRepository(dirname(__DIR__).'/content/blog/posts');
$posts=$repository->published();
if ($posts===[]) throw new RuntimeException('No published posts found.');
$permalinks=array_column($posts,'permalink');
if (count($permalinks)!==count(array_unique($permalinks))) throw new RuntimeException('Short permalink collision detected.');
$post=$posts[0];
if (!preg_match('/\\A\\d{4}-\\d{2}-\\d{2}-[a-f0-9]{6}\\z/',$post['permalink'])) throw new RuntimeException('Invalid short permalink.');
if ($repository->find($post['permalink'])['slug'] !== $post['slug']) throw new RuntimeException('Short permalink does not resolve.');
if ($repository->find($post['slug'])['permalink'] !== $post['permalink']) throw new RuntimeException('Legacy slug does not resolve.');

echo "Blog permalink smoke test passed.\n";
