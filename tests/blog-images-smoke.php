<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$count=0;
foreach (glob($root.'/content/blog/posts/*.md') ?: [] as $post) {
    $markdown=file_get_contents($post) ?: '';
    preg_match_all('/!\\[([^]]+)\\]\\((\/uploads\/blog\/[^)\s]+)\\)/u',$markdown,$images,PREG_SET_ORDER);
    foreach ($images as $image) {
        [, $alt, $url]=$image;
        if (trim($alt)==='' || preg_match('/\\A[A-Za-z0-9_.-]+\\z/',$alt)) throw new RuntimeException("Image alt text needs review: $post");
        if (!str_ends_with($url,'.webp') || !is_file($root.'/public'.$url)) throw new RuntimeException("Missing optimized image: $url");
        $count++;
    }
}

if ($count===0) throw new RuntimeException('No blog images were checked.');
echo "Blog image smoke test passed for $count images.\n";
