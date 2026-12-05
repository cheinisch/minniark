<?php

require_once __DIR__ . '/../pagetree.php';

/** Published, visible pages as a nested menu (title, url, children). */
function getPageList(): array
{
    return buildPageMenu(page_tree(), '');
}

function system_page_available(string $template): bool
{
    return match ($template) {
        'map' => is_map_enabled(),
        'timeline' => is_timeline_enabled(),
        default => hasBlogPosts(),
    };
}

function buildPageMenu(array $pages, string $parent): array
{
    $menu = [];

    foreach ($pages as $route => $page) {
        if ($page['parent'] !== $parent || $page['order'] === null || !$page['is_published']) continue;

        $url = system_url($page);
        if ($url !== null && !system_page_available($page['template'])) continue;

        $item = ['title' => $page['title'], 'url' => $url ?? page_url($route)];
        $children = buildPageMenu($pages, $route);
        if ($children) $item['children'] = $children;
        $menu[] = $item;
    }

    return $menu;
}
