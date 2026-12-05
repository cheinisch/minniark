<?php
// Folder picker of a blueprint field: button + dialog with the complete folder tree (js/folder_picker.js)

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
