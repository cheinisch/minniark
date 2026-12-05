<?php
// Theme blueprints: <theme>/blueprints/<layout>.yaml adds editor fields to a page layout

use Symfony\Component\Yaml\Yaml;

const BLUEPRINT_TYPES = ['text', 'textarea', 'number', 'select', 'checkbox', 'checkboxes'];

// frontmatter keys the editor and the page tree manage themselves
const BLUEPRINT_RESERVED = ['title', 'cover', 'tags', 'template', 'is_published', 'created_at', 'updated_at', 'published_at',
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
