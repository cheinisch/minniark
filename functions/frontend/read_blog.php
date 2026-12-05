<?php

    require_once __DIR__ . '/../../vendor/autoload.php'; // für Yaml
    require_once __DIR__ . '/../pagetree.php';

    function hasBlogPosts()
    {
        return (bool) array_filter(post_list(), fn($post) => $post['is_published']);
    }

    function count_posts()
    {
        return count(post_list());
    }


    function count_subfolders($postDir)
    {
        if (!is_dir($postDir)) {
            return 0;
        }
    
        $items = scandir($postDir);
    
        $folders = array_filter($items, function ($item) use ($postDir) {
            if (!is_string($item) || trim($item) === '.' || trim($item) === '..') {
                return false; // nur OK im Filter-Callback
            }
        
            $path = rtrim($postDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $item;
        
            $isDir = is_dir($path);
        
            return $isDir;
        });
    
        return count($folders);
    }

    

function getBlogPosts(): array
{
    $parsedown = new Parsedown();
    $posts = [];

    foreach (post_list() as $slug => $post) {
        if (!$post['is_published']) continue;

        $excerpt = $parsedown->text(mb_substr(strip_tags($post['content']), 0, 150) . '...');

        $posts[] = [
            'slug' => $slug,
            'title' => $post['title'],
            'date' => $post['created_at'],
            'excerpt' => $excerpt,
            'content' => $excerpt,
            'cover' => get_cacheimage($post['cover']),
            'is_published' => true,
            'tags' => $post['tags'],
            'photo_count' => count(get_page_album((string) ($post['album'] ?? ''))['images'] ?? []),
            'url' => page_url($post['route']),
        ];
    }

    return $posts;
}
