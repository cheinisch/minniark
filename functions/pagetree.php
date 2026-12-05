<?php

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

        $file = "$dir/$folder/default.md";
        $parsed = is_file($file) ? page_parse_file($file) : null;
        if ($parsed === null) continue;

        $meta = $parsed['meta'];
        $created = $meta['created_at'] ?? '1970-01-01';

        $pages[$route] = array_merge($meta, [
            'title' => (string) ($meta['title'] ?? ucfirst($slug)),
            'created_at' => is_int($created) ? date('Y-m-d', $created) : (string) $created,
            'cover' => (string) ($meta['cover'] ?? ''),
            'is_published' => !empty($meta['is_published']),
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

    if ($current === null) {
        if (file_exists($dir) || !mkdir($dir, 0755, true)) return null;
        $existing = [];
    } else {
        $existing = page_parse_file($current['dir'] . '/default.md')['meta'] ?? [];
        if ($dir !== $current['dir'] && (file_exists($dir) || !rename($current['dir'], $dir))) return null;
    }

    $meta = array_merge($existing, $meta);
    $meta['created_at'] = $meta['created_at'] ?? date('Y-m-d');

    return page_write_file("$dir/default.md", $meta, $content) ? $route : null;
}
