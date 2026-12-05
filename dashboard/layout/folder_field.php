<?php
// Pickers of blueprint fields: button + dialog with the folder tree or the gallery (js/folder_picker.js)

/** Prints the picker for $field; $name is the form field name, $value the stored node. */
function folder_field(string $name, array $field, string $value): void
{
    $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $allowed = array_flip(folder_values($field));
    $selected = '';

    $list = function (array $nodes) use (&$list, &$selected, $allowed, $value, $e): string {
        $html = '';
        foreach ($nodes as $node) {
            if ($node['value'] === $value) $selected = $node['label'];
            $html .= '<li>';
            if (isset($allowed[$node['value']])) {
                $html .= '<button type="button" data-folder-value="' . $e($node['value']) . '" data-folder-label="' . $e($node['label']) . '"'
                    . ' class="w-full rounded px-2 py-1 text-left text-sm hover:bg-cyan-600 hover:text-white aria-pressed:bg-cyan-600 aria-pressed:text-white"'
                    . ' aria-pressed="' . ($node['value'] === $value ? 'true' : 'false') . '">' . $e($node['label']) . '</button>';
            } else {
                $html .= '<span class="block px-2 py-1 text-sm text-black/40 dark:text-gray-500">' . $e($node['label']) . '</span>';
            }
            if ($node['children']) {
                $html .= '<ul class="ml-3 border-l border-black/10 pl-2 dark:border-white/10">' . $list($node['children']) . '</ul>';
            }
            $html .= '</li>';
        }
        return $html;
    };

    $sections = '';
    foreach (folder_tree() as $group => $nodes) {
        $sections .= '<h4 class="mt-3 mb-1 text-xs font-semibold uppercase text-black/60 dark:text-gray-400">' . $e(languageString("folder.$group")) . '</h4>';
        $sections .= $nodes ? '<ul>' . $list($nodes) . '</ul>' : '<p class="px-2 text-sm text-black/40 dark:text-gray-500">–</p>';
    }
    $none = languageString('folder.none');
    $button = 'rounded-md px-3 py-1.5 text-sm font-semibold outline-1 -outline-offset-1 outline-gray-300 dark:outline-white/10';
    ?>
<div data-folder-field data-folder-none="<?php echo $e($none); ?>" class="font-normal">
    <div class="mb-1 text-xs font-medium"><?php echo $e($field['label']); ?></div>
    <input type="hidden" name="<?php echo $e($name); ?>" value="<?php echo $e($selected === '' ? '' : $value); ?>">
    <div class="flex items-center gap-3">
        <button type="button" data-folder-open class="<?php echo $button; ?>"><?php echo $e(languageString('folder.choose')); ?></button>
        <span data-folder-current class="text-sm"><?php echo $e($selected === '' ? $none : $selected); ?></span>
    </div>
    <dialog class="m-auto w-full max-w-md rounded-md bg-white p-4 text-black shadow-lg backdrop:bg-black/50 dark:bg-neutral-900 dark:text-white">
        <h3 class="text-sm font-semibold"><?php echo $e($field['label']); ?></h3>
        <div class="max-h-96 overflow-y-auto"><?php echo $sections; ?></div>
        <div class="mt-4 flex justify-between">
            <button type="button" data-folder-value="" data-folder-label="<?php echo $e($none); ?>" class="<?php echo $button; ?>"><?php echo $e($none); ?></button>
            <button type="button" data-folder-close class="<?php echo $button; ?>"><?php echo $e(languageString('folder.cancel')); ?></button>
        </div>
    </dialog>
</div>
<?php
}

/** Cached thumbnail of a photo if there is one, otherwise the original. */
function gallery_thumb(string $file): string
{
    $meta = __DIR__ . '/../../userdata/content/images/' . pathinfo($file, PATHINFO_FILENAME) . '.yml';
    try {
        $guid = basename((string) (\Symfony\Component\Yaml\Yaml::parseFile($meta)['image']['guid'] ?? ''));
    } catch (\Exception $ex) {
        error_log("Invalid image metadata $meta: " . $ex->getMessage());
        $guid = '';
    }
    return $guid !== '' && is_file(__DIR__ . "/../../cache/images/{$guid}_S.jpg")
        ? "../cache/images/{$guid}_S.jpg" : '../userdata/content/images/' . rawurlencode($file);
}

/** Prints the gallery picker for an "image" field; $value is the stored file name. */
function image_field(string $name, array $field, string $value): void
{
    $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $images = gallery_images();
    if (!in_array($value, $images, true)) $value = '';
    $none = languageString('folder.none');
    $button = 'rounded-md px-3 py-1.5 text-sm font-semibold outline-1 -outline-offset-1 outline-gray-300 dark:outline-white/10';
    ?>
<div data-folder-field class="font-normal">
    <div class="mb-1 text-xs font-medium"><?php echo $e($field['label']); ?></div>
    <input type="hidden" name="<?php echo $e($name); ?>" value="<?php echo $e($value); ?>">
    <img data-folder-preview <?php echo $value === '' ? 'hidden' : 'src="' . $e(gallery_thumb($value)) . '"'; ?> alt="" class="mb-2 w-40 rounded border border-black/10 dark:border-white/10">
    <div class="flex items-center gap-3">
        <button type="button" data-folder-open class="<?php echo $button; ?>"><?php echo $e(languageString('folder.choose_image')); ?></button>
        <span data-folder-current class="text-sm"><?php echo $e($value === '' ? $none : $value); ?></span>
    </div>
    <dialog class="m-auto w-full max-w-3xl rounded-md bg-white p-4 text-black shadow-lg backdrop:bg-black/50 dark:bg-neutral-900 dark:text-white">
        <h3 class="mb-3 text-sm font-semibold"><?php echo $e($field['label']); ?></h3>
        <div class="grid max-h-96 grid-cols-2 gap-3 overflow-y-auto p-1 sm:grid-cols-4">
            <?php foreach ($images as $file): ?>
            <button type="button" data-folder-value="<?php echo $e($file); ?>" data-folder-label="<?php echo $e($file); ?>" aria-pressed="<?php echo $file === $value ? 'true' : 'false'; ?>" class="rounded p-1 aria-pressed:bg-cyan-600 aria-pressed:text-white hover:ring-2 hover:ring-cyan-500">
                <img src="<?php echo $e(gallery_thumb($file)); ?>" alt="" loading="lazy" class="h-28 w-full rounded object-cover">
                <span class="block truncate text-xs"><?php echo $e($file); ?></span>
            </button>
            <?php endforeach; ?>
        </div>
        <div class="mt-4 flex justify-between">
            <button type="button" data-folder-value="" data-folder-label="<?php echo $e($none); ?>" class="<?php echo $button; ?>"><?php echo $e($none); ?></button>
            <button type="button" data-folder-close class="<?php echo $button; ?>"><?php echo $e(languageString('folder.cancel')); ?></button>
        </div>
    </dialog>
</div>
<?php
}

/** Prints the gallery picker for an "images" field (several photos). */
function images_field(string $name, array $field, array $values): void
{
    $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $images = gallery_images();
    $values = array_flip(array_intersect($images, array_filter($values, 'is_string')));
    $button = 'rounded-md px-3 py-1.5 text-sm font-semibold outline-1 -outline-offset-1 outline-gray-300 dark:outline-white/10';
    ?>
<div data-folder-field class="font-normal">
    <div class="mb-1 text-xs font-medium"><?php echo $e($field['label']); ?></div>
    <input type="hidden" name="<?php echo $e($name); ?>[]" value="">
    <div class="flex items-center gap-3">
        <button type="button" data-folder-open class="<?php echo $button; ?>"><?php echo $e(languageString('folder.choose_images')); ?></button>
        <span class="text-sm"><?php echo $e(languageString('folder.selected')); ?>: <span data-folder-count><?php echo count($values); ?></span></span>
    </div>
    <dialog class="m-auto w-full max-w-3xl rounded-md bg-white p-4 text-black shadow-lg backdrop:bg-black/50 dark:bg-neutral-900 dark:text-white">
        <h3 class="mb-3 text-sm font-semibold"><?php echo $e($field['label']); ?></h3>
        <div class="grid max-h-96 grid-cols-2 gap-3 overflow-y-auto p-1 sm:grid-cols-4">
            <?php foreach ($images as $file): ?>
            <label class="cursor-pointer rounded p-1 has-checked:bg-cyan-600 has-checked:text-white hover:ring-2 hover:ring-cyan-500">
                <img src="<?php echo $e(gallery_thumb($file)); ?>" alt="" loading="lazy" class="h-28 w-full rounded object-cover">
                <span class="flex items-center gap-1 text-xs"><input type="checkbox" name="<?php echo $e($name); ?>[]" value="<?php echo $e($file); ?>" <?php echo isset($values[$file]) ? 'checked' : ''; ?>><span class="truncate"><?php echo $e($file); ?></span></span>
            </label>
            <?php endforeach; ?>
        </div>
        <div class="mt-4 flex justify-end">
            <button type="button" data-folder-close class="<?php echo $button; ?>"><?php echo $e(languageString('folder.done')); ?></button>
        </div>
    </dialog>
</div>
<?php
}
