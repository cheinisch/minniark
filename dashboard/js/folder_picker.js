// Opens the folder tree dialog and writes the chosen node into the hidden input
document.querySelectorAll('[data-folder-field]').forEach((field) => {
    const dialog = field.querySelector('dialog');
    const input = field.querySelector('input[type="hidden"]');

    field.querySelector('[data-folder-open]').addEventListener('click', () => dialog.showModal());
    field.querySelector('[data-folder-close]').addEventListener('click', () => dialog.close());

    dialog.querySelectorAll('[data-folder-value]').forEach((button) => {
        button.addEventListener('click', () => {
            input.value = button.dataset.folderValue;
            field.querySelector('[data-folder-current]').textContent = button.dataset.folderLabel;
            dialog.querySelectorAll('[aria-pressed]').forEach((other) => {
                other.setAttribute('aria-pressed', other.dataset.folderValue === input.value ? 'true' : 'false');
            });
            input.dispatchEvent(new Event('change', { bubbles: true }));
            dialog.close();
        });
    });
});
