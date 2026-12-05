<?php

    require_once(__DIR__ . "/../../vendor/autoload.php");
    require_once __DIR__ . '/../pagetree.php';

    function saveNewEssay(
        string $title,
        string $content,
        array $tags = [],
        bool $isPublished = false,
        string $cover = '',
        array $extra = []
    ): string {
        $pages = page_tree();
        $blog = blog_route($pages) ?? create_blog_page($pages);
        if ($blog === null) return '';

        $now = date('Y-m-d');
        $meta = array_merge($extra, [
            'title' => $title,
            'created_at' => $now,
            'updated_at' => $now,
            'published_at' => $extra['published_at'] ?? ($isPublished ? $now : null),
            'is_published' => $isPublished,
            'tags' => array_values($tags),
            'cover' => $cover,
        ]);

        $route = page_store(null, generateSlug($title), $blog, null, $meta, $content);

        return $route === null ? '' : basename($route);
    }

    /** Returns the new slug, or null on failure. */
    function updateEssay(string $slug, array $data, string $oldSlug): ?string
    {
        $post = post_list()[$oldSlug] ?? null;
        if ($post === null) return null;

        $content = $data['content'] ?? $post['content'];
        unset($data['content']);
        if (isset($data['tags'])) $data['tags'] = array_values($data['tags']);
        $data['updated_at'] = date('Y-m-d');

        $route = page_store($post['route'], $slug, $post['parent'], $post['order'], $data, $content);

        return $route === null ? null : basename($route);
    }

    function removeEssay(string $slug): bool
    {
        $post = post_list()[$slug] ?? null;

        return $post !== null && removepage($post['route']);
    }

    function getEssayData(string $slug): array
    {
        return post_list()[$slug] ?? [];
    }

    function count_posts()
    {
        return count(post_list());
    }

    function count_subfolders($postDir)
    {
        if (!is_dir($postDir)) {
            error_log("Verzeichnis nicht gefunden: $postDir");
            return 0;
        }
    
        $items = scandir($postDir);
    
        $folders = array_filter($items, function ($item) use ($postDir) {
            if (!is_string($item) || trim($item) === '.' || trim($item) === '..') {
                error_log("Übersprungen: >" . var_export($item, true) . "<");
                return false; // nur OK im Filter-Callback
            }
        
            $path = rtrim($postDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $item;
        
            $isDir = is_dir($path);
            error_log("Pfad geprüft: $path → " . ($isDir ? 'Ordner' : 'kein Ordner'));
        
            return $isDir;
        });
    
        return count($folders);
    }

    function get_postyearlist(bool $mobile): void
    {
        $counts = [];
        foreach (post_list() as $post) {
            $year = substr($post['created_at'], 0, 4);
            if (ctype_digit($year)) $counts[$year] = ($counts[$year] ?? 0) + 1;
        }
        ksort($counts);

        foreach ($counts as $year => $count) {
            echo "<li><a href=\"pages.php?type=post&amp;year=$year\" class=\"group flex items-center rounded-md px-1 pl-11 text-sm/6 text-gray-400 hover:bg-white/5 hover:text-white\">$year ($count)</a></li>\n";
        }
    }

    function get_posts($year = null, $tag = null): array
    {
        $posts = [];

        foreach (post_list() as $post) {
            if ($year !== null && substr($post['created_at'], 0, 4) !== $year) continue;

            $tags = array_map(fn($t) => strtolower(trim((string) $t)), (array) $post['tags']);
            if ($tag !== null && !in_array(strtolower($tag), $tags, true)) continue;

            $post['content'] = mb_substr(strip_tags($post['content']), 0, 500) . '...';
            $posts[] = $post;
        }

        return $posts;
    }

    function get_posttaglist(bool $mobile): void
    {
        $counts = [];
        foreach (post_list() as $post) {
            foreach ((array) $post['tags'] as $tag) {
                $tag = strtolower(trim((string) $tag));
                if ($tag !== '') $counts[$tag] = ($counts[$tag] ?? 0) + 1;
            }
        }
        ksort($counts);

        foreach ($counts as $tag => $count) {
            echo '<li><a href="pages.php?type=post&amp;tag=' . urlencode($tag) . '" class="group flex items-center rounded-md px-1 pl-11 text-sm/6 text-gray-400 hover:bg-white/5 hover:text-white">'
                . htmlspecialchars($tag) . " ($count)</a></li>\n";
        }
    }
