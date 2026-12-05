<?php

    require_once(__DIR__ . "/../../vendor/autoload.php");

    require_once __DIR__ . '/../pagetree.php';

    function saveNewPage(
        string $title,
        string $content,
        bool $isPublished = false,
        string $cover = '',
        string $parent = '',
        ?int $order = null
    ): string {
        $meta = ['title' => $title, 'is_published' => $isPublished, 'cover' => $cover];

        return page_store(null, generateSlug($title), $parent, $order, $meta, $content) ?? '';
    }

    function updatepage(string $slug, array $data, string $oldSlug): bool
    {
        $page = page_find($oldSlug);
        if ($page === null) return false;

        $meta = array_intersect_key($data, array_flip(['title', 'cover', 'is_published']));
        $parent = $data['parent'] ?? $page['parent'];
        $order = array_key_exists('order', $data) ? $data['order'] : $page['order'];

        return page_store($oldSlug, basename($slug), $parent, $order, $meta, $data['content'] ?? $page['content']) !== null;
    }

    // Pages with subpages are not removed.
    function removepage(string $slug): bool
    {
        $page = page_find($slug);
        if ($page === null || glob($page['dir'] . '/*', GLOB_ONLYDIR)) return false;

        foreach (array_diff(scandir($page['dir']), ['.', '..']) as $file) {
            if (!unlink($page['dir'] . '/' . $file)) return false;
        }

        return rmdir($page['dir']);
    }


    function getpageData(string $slug): array
    {
        return page_find($slug) ?? [];
    }



    /** Additional page layouts of the active theme. */
    function theme_page_layouts(): array
    {
        $theme = basename(get_settings_array_data()['theme'] ?? 'basic');
        $layouts = [];

        // templates that need a special route make no sense as page layout; components/ is not scanned
        $hidden = ['page', 'post', 'home', 'image', 'album', 'collection', '404'];

        foreach (glob(theme_template_dir($theme) . '/*.twig') as $file) {
            $name = basename($file, '.twig');
            if (preg_match('/^[a-z0-9_\-]+(\.[a-z0-9_\-]+)*$/', $name) && !in_array($name, $hidden, true)) $layouts[] = $name;
        }

        return $layouts;
    }

    function count_pages()
    {
        return count(static_pages());
    }


    function get_pageyearlist(bool $mobile): void
    {
        $yearCounts = [];

        foreach (page_tree() as $page) {
            $year = substr($page['created_at'], 0, 4);
            if (!ctype_digit($year)) continue;
            $yearCounts[$year] = ($yearCounts[$year] ?? 0) + 1;
        }

        ksort($yearCounts);

        foreach ($yearCounts as $year => $count) {
            echo "
            <li>
            <a href=\"pages.php?year=$year\"
                class=\"group flex items-center rounded-md px-1 pl-11 text-sm/6 text-gray-400 hover:bg-white/5 hover:text-white\">
                $year ($count)
            </a>
            </li>\n";
        }
    }

        
    function get_pages($year = null): array
    {
        $pages = [];

        foreach (page_tree() as $page) {
            if ($year !== null && substr($page['created_at'], 0, 4) !== $year) continue;
            $page['content'] = mb_substr(strip_tags($page['content']), 0, 500) . '...';
            $pages[] = $page;
        }

        return $pages;
    }
