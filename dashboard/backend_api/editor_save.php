<?php
// Saves every kind of page (pages, blog posts, blog, map, timeline) from editor.php

require_once __DIR__ . '/../../functions/function_backend.php';
security_checklogin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit;
}

$fail = function (): never {
    http_response_code(400);
    exit(htmlspecialchars(languageString('page.save_failed')));
};

$input = fn(string $key): string => trim((string) ($_POST[$key] ?? ''));

$title = $input('title');
$original = $input('original');
$pages = page_tree();
$current = $original === '' ? null : ($pages[$original] ?? null);

if ($title === '' || ($original !== '' && $current === null)) $fail();

$parent = $input('parent');
$order = ctype_digit($input('order')) ? (int) $input('order') : null;
// an empty folder name keeps the current one; changing it changes the URL
$slug = $input('slug') ?: ($current === null ? generateSlug($title) : basename($original));
$published = ($_POST['is_published'] ?? '') === 'true';
$blog = blog_route($pages);

$meta = [
    'title' => $title,
    'cover' => basename($input('cover')),
    'is_published' => $published,
    'updated_at' => date('Y-m-d'),
];

$tags = array_values(array_filter(array_map('trim', explode(',', $input('tags'))), fn($t) => $t !== ''));
if ($tags || isset($current['tags'])) $meta['tags'] = $tags;

$publishedAt = $input('published_at');
if ($publishedAt === '' && $published && $parent === $blog) $publishedAt = date('Y-m-d');
if ($publishedAt !== '' || isset($current['published_at'])) $meta['published_at'] = $publishedAt === '' ? null : $publishedAt;

// optional dates: only stored when set, cleared when emptied
foreach (['date', 'unpublished_at'] as $key) {
    $value = $input($key);
    if ($value !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) $fail();
    if ($value !== '' || !empty($current[$key])) $meta[$key] = $value === '' ? null : $value;
}

// blog, map and timeline keep their layout, it defines what they are
if (isset($_POST['template']) && ($current === null || system_url($current) === null)) {
    $template = $input('template');
    // blog, map and timeline layouts on other pages do not replace the system pages
    $isView = isset(SYSTEM_PAGES[$template]);
    $meta['template'] = $template;
    if ($isView || isset($current['extra_view'])) $meta['extra_view'] = $isView;
}

// fields of the theme blueprint for the page's layout
$layout = blueprint_layout((string) ($meta['template'] ?? $current['template'] ?? ''), $blog !== null && $parent === $blog);
$submitted = $_POST['blueprint'][$layout] ?? null;
if (isset(theme_blueprints()[$layout]) && is_array($submitted)) {
    $meta = array_merge($meta, blueprint_values(theme_blueprints()[$layout]['fields'], $submitted));
}

// fields added by enabled plugins
foreach (glob(__DIR__ . '/../../userdata/plugins/*', GLOB_ONLYDIR) as $pluginDir) {
    if (!is_file("$pluginDir/settings.json") || !is_file("$pluginDir/admin/post.json")) continue;
    if (empty(json_decode(file_get_contents("$pluginDir/settings.json"), true)['enabled'])) continue;

    foreach (json_decode(file_get_contents("$pluginDir/admin/post.json"), true)['fields'] ?? [] as $field) {
        $key = $field['key'];
        $meta[$key] = ($field['type'] ?? 'text') === 'toggle' ? ($_POST[$key] ?? 'false') === 'true' : $input($key);
    }
}

$route = page_store($current === null ? null : $original, basename($slug), $parent, $order, $meta, $input('content'));

if ($route === null) $fail();

sitemap();
header('Location: ../editor.php?edit=' . rawurlencode($route));
exit;
