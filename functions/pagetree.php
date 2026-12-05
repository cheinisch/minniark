<?php

// The Markdown file name selects the theme layout (gallery.md -> gallery.twig, default.md -> page.twig).
// Frontmatter "template:" overrides it.
//
// Grav-style page storage:
// userdata/content/page/[NN.]<slug>/default.md (YAML frontmatter + Markdown), nested folders are subpages.
// A numeric folder prefix sets the order and shows the page in the automatic menu.

require_once __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\Yaml\Yaml;

function pages_base_dir(): string
{
    return __DIR__ . '/../userdata/content/page';
}

function page_parse_file(string $file): ?array
{
    $raw = @file_get_contents($file);
    if ($raw === false) return null;

    if (!preg_match('/\A(?:\xEF\xBB\xBF)?---\R(.*?)^---[ \t]*(?:\R|\z)(.*)\z/ms', $raw, $m)) {
        return ['meta' => [], 'content' => $raw];
    }

    try {
        $meta = Yaml::parse($m[1]);
    } catch (\Exception $e) {
        error_log("Invalid page frontmatter in $file: " . $e->getMessage());
        return null;
    }

    return ['meta' => is_array($meta) ? $meta : [], 'content' => ltrim($m[2], "\r\n")];
}

/** The Markdown file of a page folder; default.md wins if there are several. */
function page_file(string $dir, string $slug): ?string
{
    // not yet migrated folder of the former layout
    if (is_file("$dir/$slug.yml")) return null;
    if (is_file("$dir/default.md")) return "$dir/default.md";

    foreach (scandir($dir) as $file) {
        if (preg_match('/^[a-z0-9_\-]+(\.[a-z0-9_\-]+)*\.md$/', $file)) return "$dir/$file";
    }
    return null;
}

function page_write_file(string $file, array $meta, string $content): bool
{
    $yaml = Yaml::dump($meta, 2, 4);
    return file_put_contents($file, "---\n" . $yaml . "---\n\n" . $content, LOCK_EX) !== false;
}

/** @return array<string, array> all pages keyed by route ("about/equipment"), in tree order */
function page_tree(string $dir = '', string $parent = ''): array
{
    if ($dir === '') {
        migrate_legacy_pages();
        migrate_legacy_essays();
        ensure_system_pages();
        $dir = pages_base_dir();
    }
    if (!is_dir($dir)) return [];

    $folders = array_filter(scandir($dir), fn($f) => $f[0] !== '.' && is_dir("$dir/$f") && !is_link("$dir/$f"));
    natsort($folders);

    $pages = [];
    foreach ($folders as $folder) {
        preg_match('/^(?:(\d+)\.)?(.+)$/', $folder, $m);
        $order = $m[1] === '' ? null : (int) $m[1];
        $slug = $m[2];
        $route = $parent === '' ? $slug : "$parent/$slug";

        $file = page_file("$dir/$folder", $slug);
        $parsed = $file === null ? null : page_parse_file($file);
        if ($parsed === null) continue;

        $meta = $parsed['meta'];
        $created = $meta['created_at'] ?? '1970-01-01';
        // unquoted YAML dates arrive as timestamps
        $day = fn($value): string => is_int($value) ? date('Y-m-d', $value) : (string) $value;
        $unpublishedAt = $day($meta['unpublished_at'] ?? '');
        $expired = $unpublishedAt !== '' && $unpublishedAt <= date('Y-m-d');

        $name = basename($file, '.md');

        $pages[$route] = array_merge($meta, [
            'template' => (string) ($meta['template'] ?? ($name === 'default' ? '' : $name)),
            'file' => $file,
            'title' => (string) ($meta['title'] ?? ucfirst($slug)),
            'created_at' => is_int($created) ? date('Y-m-d', $created) : (string) $created,
            'cover' => (string) ($meta['cover'] ?? ''),
            // publish_enabled is the stored switch, is_published also honours the end date
            'publish_enabled' => !empty($meta['is_published']),
            'is_published' => !empty($meta['is_published']) && !$expired,
            'unpublished_at' => $unpublishedAt,
            'date' => $day($meta['date'] ?? ''),
            'slug' => $route,
            'parent' => $parent,
            'order' => $order,
            'depth' => substr_count($route, '/'),
            'dir' => "$dir/$folder",
            'content' => $parsed['content'],
        ]);

        $pages += page_tree("$dir/$folder", $route);
    }

    return $pages;
}

function page_find(string $route): ?array
{
    return page_tree()[$route] ?? null;
}

/** Converts the former <slug>/<slug>.yml + <slug>.md layout. The originals are copied to page_backup/ first. */
function migrate_legacy_pages(): void
{
    $base = pages_base_dir();
    if (!is_dir($base)) return;

    $legacy = [];
    foreach (scandir($base) as $folder) {
        if ($folder[0] === '.' || !is_file("$base/$folder/$folder.yml") || is_file("$base/$folder/default.md")) continue;

        try {
            $yaml = Yaml::parseFile("$base/$folder/$folder.yml");
        } catch (\Exception $e) {
            error_log("Page migration skipped $folder: " . $e->getMessage());
            continue;
        }
        if (isset($yaml['page']['title'])) $legacy[$folder] = $yaml['page'];
    }
    if (!$legacy) return;

    $lock = fopen("$base/.migration.lock", 'c');
    if (!$lock || !flock($lock, LOCK_EX)) return;

    // keep the previous menu order: newest first
    uasort($legacy, fn($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

    $backup = dirname($base) . '/page_backup';
    $order = count(glob("$base/[0-9]*.*", GLOB_ONLYDIR));

    // the backup contains drafts, so it must not be served
    if (!is_dir($backup)) mkdir($backup, 0755, true);
    file_put_contents("$backup/.htaccess", "Require all denied\n");

    foreach ($legacy as $folder => $meta) {
        $dir = "$base/$folder";
        clearstatcache();
        if (!is_file("$dir/$folder.yml")) continue; // another request was faster

        $copy = "$backup/$folder-" . date('Ymd-His');
        if (!is_dir($copy) && !mkdir($copy, 0755, true)) continue;
        if (!copy("$dir/$folder.yml", "$copy/$folder.yml")) continue;
        if (is_file("$dir/$folder.md") && !copy("$dir/$folder.md", "$copy/$folder.md")) continue;

        unset($meta['slug']);
        $content = is_file("$dir/$folder.md") ? file_get_contents("$dir/$folder.md") : '';
        if (!page_write_file("$dir/default.md", $meta, $content)) continue;

        unlink("$dir/$folder.yml");
        if (is_file("$dir/$folder.md")) unlink("$dir/$folder.md");

        $target = sprintf('%s/%02d.%s', $base, ++$order, $folder);
        if (!preg_match('/^\d+\./', $folder) && !file_exists($target)) rename($dir, $target);
    }

    flock($lock, LOCK_UN);
    fclose($lock);
}

/**
 * Creates or updates a page. $original is the current route, or null for a new page.
 * Returns the new route, or null on failure.
 */
function page_store(?string $original, string $slug, string $parent, ?int $order, array $meta, string $content): ?string
{
    $pages = page_tree();
    $current = $original === null ? null : ($pages[$original] ?? null);

    if ($original !== null && $current === null) return null;
    if ($parent !== '' && !isset($pages[$parent])) return null;
    // a page cannot be moved below itself
    if ($original !== null && ($parent === $original || str_starts_with($parent, "$original/"))) return null;

    $slug = trim(preg_replace('/[^a-z0-9_]+/', '-', strtolower($slug)), '-');
    if ($slug === '') $slug = 'page';

    $unique = $slug;
    for ($i = 1; ; $i++) {
        $route = $parent === '' ? $unique : "$parent/$unique";
        if (!isset($pages[$route]) || $route === $original) break;
        $unique = "$slug-$i";
    }

    $parentDir = $parent === '' ? pages_base_dir() : $pages[$parent]['dir'];
    $dir = $parentDir . '/' . ($order === null ? $unique : sprintf('%02d.%s', $order, $unique));

    // a "template" entry renames the Markdown file
    $template = $meta['template'] ?? null;
    unset($meta['template']);

    if ($current === null) {
        if (file_exists($dir) || !mkdir($dir, 0755, true)) return null;
        $existing = [];
        $name = 'default.md';
    } else {
        $existing = page_parse_file($current['file'])['meta'] ?? [];
        $name = basename($current['file']);
        if ($dir !== $current['dir'] && (file_exists($dir) || !rename($current['dir'], $dir))) return null;
    }

    if ($template !== null && preg_match('/^([a-z0-9_\-]+(\.[a-z0-9_\-]+)*)?$/', $template)) {
        $newName = ($template === '' ? 'default' : $template) . '.md';
        if ($newName !== $name && is_file("$dir/$name") && !rename("$dir/$name", "$dir/$newName")) return null;
        $name = $newName;
        unset($existing['template']);
    }

    $meta = array_merge($existing, $meta);
    $meta['created_at'] = $meta['created_at'] ?? date('Y-m-d');

    return page_write_file("$dir/$name", $meta, $content) ? $route : null;
}

// Blog posts are the direct subpages of the page with "template: blog".

function blog_route(array $pages): ?string
{
    foreach ($pages as $route => $page) {
        if (($page['template'] ?? '') === 'blog' && empty($page['extra_view'])) return $route;
    }
    return null;
}

function create_blog_page(array $pages): ?string
{
    $base = pages_base_dir();
    for ($slug = 'blog', $i = 1; isset($pages[$slug]) || file_exists("$base/$slug"); $i++) {
        $slug = "blog-$i";
    }

    $meta = ['title' => 'Blog', 'created_at' => date('Y-m-d'), 'is_published' => true];

    return mkdir("$base/$slug", 0755, true) && page_write_file("$base/$slug/blog.md", $meta, '') ? $slug : null;
}

/** @return array<string, array> posts keyed by their slug, newest first */
function post_list(?array $pages = null, ?string $blog = null): array
{
    $pages ??= page_tree();
    // any page can serve as a folder of posts; unknown routes fall back to the blog
    if ($blog === null || !isset($pages[$blog])) $blog = blog_route($pages);
    if ($blog === null) return [];

    $posts = [];
    foreach ($pages as $route => $page) {
        if ($page['parent'] !== $blog) continue;
        $slug = basename($route);
        $posts[$slug] = array_merge(['tags' => [], 'published_at' => '', 'updated_at' => ''], $page, ['slug' => $slug, 'route' => $route]);
    }

    uasort($posts, fn($a, $b) => strcmp($b['date'] ?: $b['created_at'], $a['date'] ?: $a['created_at']));

    return $posts;
}

// Blog, map and timeline are pages with a special template and a fixed URL.
/** Folder holding a theme's Twig files: <theme>/template, or the theme root for older themes. */
function theme_template_dir(string $theme): string
{
    $root = __DIR__ . '/../userdata/template/' . basename($theme);

    return is_dir("$root/template") ? "$root/template" : $root;
}

const SYSTEM_PAGES = ['blog' => 'Blog', 'map' => 'Map', 'timeline' => 'Timeline'];

// first URL segments used by the application itself
const RESERVED_SLUGS = ['home', 'albums', 'album', 'collection', 'collections', 'i', 'p', 'dashboard', 'page-media',
    'api', 'app', 'cache', 'userdata', 'vendor', 'lib', 'functions', 'language', 'docker'];

/** Public URL of a page. Pages with a reserved name stay below /p/. */
function page_url(string $route): string
{
    $reserved = in_array(explode('/', $route)[0], RESERVED_SLUGS, true);

    return ($reserved ? '/p/' : '/') . $route;
}

/** URL of a system page, /<template> as long as it does not exist yet. */
function template_url(string $template): string
{
    $page = system_page(page_tree(), $template);

    return $page === null ? "/$template" : page_url($page['slug']);
}

function system_url(array $page): ?string
{
    // pages that only reuse the map or timeline layout (extra_view) are normal pages
    return isset(SYSTEM_PAGES[$page['template'] ?? '']) && empty($page['extra_view']) ? page_url($page['slug']) : null;
}

function system_page(array $pages, string $template): ?array
{
    foreach ($pages as $page) {
        if (($page['template'] ?? '') === $template && empty($page['extra_view'])) return $page;
    }
    return null;
}

function ensure_system_pages(): void
{
    $base = pages_base_dir();
    if (!is_dir($base) || !is_writable($base)) return;

    $lock = fopen("$base/.migration.lock", 'c');
    if (!$lock || !flock($lock, LOCK_EX)) return;

    $pages = page_tree($base);
    foreach (SYSTEM_PAGES as $template => $title) {
        if (system_page($pages, $template) !== null) continue;

        for ($slug = $template, $i = 1; isset($pages[$slug]) || file_exists("$base/$slug"); $i++) {
            $slug = "$template-$i";
        }

        $meta = ['title' => $title, 'created_at' => date('Y-m-d'), 'is_published' => true];
        if (mkdir("$base/$slug", 0755)) page_write_file("$base/$slug/$template.md", $meta, '');
    }

    flock($lock, LOCK_UN);
    fclose($lock);
}

/** All pages except blog posts. */
function page_entries(): array
{
    $pages = page_tree();
    $blog = blog_route($pages);

    return array_filter($pages, fn($p) => $blog === null || $p['parent'] !== $blog);
}

/** Pages that are neither blog, map nor timeline. */
function static_pages(): array
{
    return array_filter(page_entries(), fn($p) => system_url($p) === null);
}

/** Moves userdata/content/essay/<slug>/ below the blog page. The originals are copied to page_backup/ first. */
function migrate_legacy_essays(): void
{
    $base = pages_base_dir();
    $old = dirname($base) . '/essay';
    if (!is_dir($old) || !is_dir($base)) return;

    $legacy = array_filter(scandir($old), fn($f) => $f[0] !== '.' && is_file("$old/$f/$f.yml"));
    if (!$legacy) return;

    $lock = fopen("$base/.migration.lock", 'c');
    if (!$lock || !flock($lock, LOCK_EX)) return;

    $backup = dirname($base) . '/page_backup';
    if (!is_dir($backup)) mkdir($backup, 0755, true);
    file_put_contents("$backup/.htaccess", "Require all denied\n");

    foreach ($legacy as $folder) {
        clearstatcache();
        $source = "$old/$folder";
        if (!is_file("$source/$folder.yml")) continue; // another request was faster

        try {
            $meta = Yaml::parseFile("$source/$folder.yml")['essay'] ?? null;
        } catch (\Exception $e) {
            error_log("Post migration skipped $folder: " . $e->getMessage());
            continue;
        }
        if (!is_array($meta)) continue;

        $pages = page_tree($base);
        $blog = blog_route($pages) ?? create_blog_page($pages);
        if ($blog === null) break;
        $blogDir = $pages[$blog]['dir'] ?? "$base/$blog";

        $copy = "$backup/essay-$folder-" . date('Ymd-His');
        if (!is_dir($copy) && !mkdir($copy, 0755, true)) continue;
        if (!copy("$source/$folder.yml", "$copy/$folder.yml")) continue;
        if (is_file("$source/$folder.md") && !copy("$source/$folder.md", "$copy/$folder.md")) continue;

        for ($slug = $folder, $i = 1; isset($pages["$blog/$slug"]) || file_exists("$blogDir/$slug"); $i++) {
            $slug = "$folder-$i";
        }

        unset($meta['slug']);
        $meta['title'] = $meta['title'] ?? ucfirst($folder);
        $content = is_file("$source/$folder.md") ? file_get_contents("$source/$folder.md") : '';

        if (!mkdir("$blogDir/$slug", 0755) || !page_write_file("$blogDir/$slug/default.md", $meta, $content)) continue;

        unlink("$source/$folder.yml");
        if (is_file("$source/$folder.md")) unlink("$source/$folder.md");
        @rmdir($source); // stays if it holds other files
    }

    flock($lock, LOCK_UN);
    fclose($lock);
}

// Images stored next to a page's Markdown file, referenced there by file name only.

const PAGE_IMAGE_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];

/** @return string[] file names of the images in a page folder */
function page_images(array $page): array
{
    $files = is_dir($page['dir']) ? scandir($page['dir']) : [];

    return array_values(array_filter($files, fn($file) => page_image_path($page, $file) !== null));
}

/** Full path of a page image, null for anything that is not an image inside the page folder. */
function page_image_path(array $page, string $file): ?string
{
    if ($file === '' || $file[0] === '.' || basename($file) !== $file) return null;
    if (!isset(PAGE_IMAGE_TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))])) return null;

    $dir = realpath($page['dir']);
    $path = realpath($page['dir'] . '/' . $file);

    return $dir !== false && $path !== false && is_file($path) && str_starts_with($path, $dir . DIRECTORY_SEPARATOR) ? $path : null;
}

function page_image_url(string $route, string $file): string
{
    return '/page-media/' . implode('/', array_map('rawurlencode', explode('/', "$route/$file")));
}

/** Points relative image names in rendered page content to their public URL. */
function page_image_links(string $html, string $route): string
{
    $page = page_find($route);
    if ($page === null) return $html;

    return preg_replace_callback('/\b(src|href)="([^"\/:?#]+)"/', function ($m) use ($page, $route) {
        $file = rawurldecode(html_entity_decode($m[2], ENT_QUOTES));

        return page_image_path($page, $file) === null ? $m[0] : $m[1] . '="' . htmlspecialchars(page_image_url($route, $file)) . '"';
    }, $html);
}

function page_image_send(string $path): void
{
    header('Content-Type: ' . PAGE_IMAGE_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))]);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
}

