<?php

require_once __DIR__ . '/../pagetree.php';

/** Published, visible pages as a nested menu (title, url, children). */
function getPageList(): array
{
    return buildPageMenu(page_tree(), '');
}

function buildPageMenu(array $pages, string $parent): array
{
    $menu = [];

    foreach ($pages as $route => $page) {
        if ($page['parent'] !== $parent || $page['order'] === null || !$page['is_published']) continue;

        $item = ['title' => $page['title'], 'url' => '/p/' . $route];
        $children = buildPageMenu($pages, $route);
        if ($children) $item['children'] = $children;
        $menu[] = $item;
    }

    return $menu;
}
