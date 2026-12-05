<?php
// Theme blueprints: <theme>/blueprints/<layout>.yaml adds editor fields to a page layout

use Symfony\Component\Yaml\Yaml;

const BLUEPRINT_TYPES = ['text', 'textarea', 'number', 'select', 'checkbox', 'checkboxes', 'folder', 'image', 'images'];

// node kinds a "folder" field can select (blueprint key "select")
const FOLDER_KINDS = ['page', 'collection', 'album'];

// frontmatter keys the editor and the page tree manage themselves
const BLUEPRINT_RESERVED = ['title', 'cover', 'tags', 'template', 'is_published', 'created_at', 'updated_at', 'published_at',
    'unpublished_at', 'date', 'publish_enabled',
    'extra_view', 'file', 'slug', 'parent', 'order', 'depth', 'dir', 'content', 'children', 'url', 'route'];

/** @return array<string, array{title: string, fields: array}> blueprints of the active theme, keyed by layout */
function theme_blueprints(): array
{
    $theme = basename(get_settings_array_data()['theme'] ?? 'basic');
    $blueprints = [];

    foreach (glob(__DIR__ . "/../../userdata/template/$theme/blueprints/*.yaml") ?: [] as $file) {
        try {
            $data = Yaml::parseFile($file);
        } catch (\Exception $e) {
            error_log("Invalid blueprint $file: " . $e->getMessage());
            continue;
        }

        $fields = [];
        foreach ((array) ($data['fields'] ?? []) as $key => $field) {
            if (!preg_match('/^[a-z][a-z0-9_]*$/', (string) $key) || in_array($key, BLUEPRINT_RESERVED, true)) continue;
            if (!is_array($field) || !in_array($field['type'] ?? 'text', BLUEPRINT_TYPES, true)) continue;
            $fields[$key] = $field + ['type' => 'text', 'label' => $key];
        }

        $layout = basename($file, '.yaml');
        if ($fields) $blueprints[$layout] = ['title' => (string) ($data['title'] ?? $layout), 'fields' => $fields];
    }

    return $blueprints;
}

/** Blueprint name of a page: its layout, otherwise "post" or "page". */
function blueprint_layout(string $template, bool $isPost): string
{
    if ($template !== '' && $template !== 'default') return $template;
    return $isPost ? 'post' : 'page';
}

/** Frontmatter values of the submitted blueprint fields; anything not in the blueprint is ignored. */
function blueprint_values(array $fields, array $input): array
{
    $values = [];

    foreach ($fields as $key => $field) {
        $raw = $input[$key] ?? null;
        $options = array_map('strval', array_keys((array) ($field['options'] ?? [])));

        if ($field['type'] === 'checkbox') {
            $values[$key] = $raw === 'true';
        } elseif ($field['type'] === 'checkboxes') {
            $values[$key] = array_values(array_intersect($options, array_filter((array) $raw, 'is_string')));
        } elseif ($field['type'] === 'folder') {
            $values[$key] = is_string($raw) && in_array($raw, folder_values($field), true) ? $raw : null;
        } elseif ($field['type'] === 'images') {
            $values[$key] = array_values(array_intersect(gallery_images(), array_filter((array) $raw, 'is_string')));
        } elseif ($field['type'] === 'image') {
            $values[$key] = is_string($raw) && in_array($raw, gallery_images(), true) ? $raw : null;
        } elseif (is_string($raw)) {
            $raw = trim(str_replace("\r\n", "\n", $raw));
            if ($field['type'] === 'number') {
                $values[$key] = is_numeric($raw) ? $raw + 0 : null;
            } elseif ($field['type'] === 'select') {
                $values[$key] = in_array($raw, $options, true) ? $raw : null;
            } else {
                $values[$key] = $raw === '' ? null : $raw;
            }
        }
    }

    return $values;
}

/**
 * Everything a "folder" field can show: the page tree (with posts), collections with their albums, and all albums.
 * Node values look like "page:blog/my-post", "collection:travel" or "album:rhine".
 *
 * @return array<string, array<int, array{value: string, label: string, kind: string, children: array}>>
 */
function folder_tree(): array
{
    static $tree = null;
    if ($tree !== null) return $tree;

    $node = fn(string $kind, string $id, string $label, array $children = []): array
        => ['value' => "$kind:$id", 'label' => $label !== '' ? $label : $id, 'kind' => $kind, 'children' => $children];

    $pages = page_tree();
    $branch = function (string $parent) use (&$branch, $pages, $node): array {
        $nodes = [];
        foreach ($pages as $route => $page) {
            if ($page['parent'] === $parent) {
                $nodes[] = $node('page', (string) $route, (string) ($page['title'] ?? ''), $branch((string) $route));
            }
        }
        return $nodes;
    };

    $albums = [];
    foreach (getAlbumList() as $album) {
        $albums[$album['slug']] = $node('album', (string) $album['slug'], (string) $album['title']);
    }

    $collections = [];
    foreach (getCollectionList() as $collection) {
        $members = (array) (getCollectionData($collection['slug'])['albums'] ?? []);
        $children = array_values(array_intersect_key($albums, array_flip(array_filter($members, 'is_string'))));
        $collections[] = $node('collection', $collection['slug'], (string) $collection['title'], $children);
    }

    return $tree = ['pages' => $branch(''), 'collections' => $collections, 'albums' => array_values($albums)];
}

/** @return string[] values a folder field accepts */
function folder_values(array $field): array
{
    $kinds = array_intersect(FOLDER_KINDS, (array) ($field['select'] ?? ['page'])) ?: ['page'];

    return array_keys(array_intersect(folder_kinds(), $kinds));
}

/** @return array<string, string> node value => kind */
function folder_kinds(): array
{
    $kinds = [];
    $walk = function (array $nodes) use (&$walk, &$kinds): void {
        foreach ($nodes as $node) {
            $kinds[$node['value']] = $node['kind'];
            $walk($node['children']);
        }
    };
    foreach (folder_tree() as $nodes) $walk($nodes);

    return $kinds;
}

/** @return string[] file names an "image" field accepts: photos with metadata, newest file first */
function gallery_images(): array
{
    static $images = null;
    if ($images !== null) return $images;

    $dir = __DIR__ . '/../../userdata/content/images/';
    $files = [];
    foreach (glob($dir . '*') ?: [] as $path) {
        if (!preg_match('/\.(jpe?g|png|gif|webp)$/i', $path)) continue;
        if (is_file($dir . pathinfo($path, PATHINFO_FILENAME) . '.yml')) $files[basename($path)] = filemtime($path);
    }
    arsort($files);

    return $images = array_map('strval', array_keys($files));
}
