// Opens a picker dialog (folder tree or gallery) and writes the chosen value into the hidden input
document.querySelectorAll('[data-folder-field]').forEach((field) => {
    const dialog = field.querySelector('dialog');
    const input = field.querySelector('input[type="hidden"]');

    field.querySelector('[data-folder-open]').addEventListener('click', () => dialog.showModal());
    field.querySelector('[data-folder-close]').addEventListener('click', () => dialog.close());

    dialog.querySelectorAll('[data-folder-value]').forEach((button) => {
        button.addEventListener('click', () => {
            input.value = button.dataset.folderValue;
            field.querySelector('[data-folder-current]').textContent = button.dataset.folderLabel;
            const preview = field.querySelector('[data-folder-preview]');
            if (preview) {
                const thumb = button.querySelector('img');
                preview.hidden = !thumb;
                if (thumb) preview.src = thumb.src;
            }
            dialog.querySelectorAll('[aria-pressed]').forEach((other) => {
                other.setAttribute('aria-pressed', other.dataset.folderValue === input.value ? 'true' : 'false');
            });
            input.dispatchEvent(new Event('change', { bubbles: true }));
            dialog.close();
        });
    });
});

// several photos: show how many are ticked
document.querySelectorAll('[data-folder-count]').forEach((counter) => {
    const field = counter.closest('[data-folder-field]');
    field.addEventListener('change', () => {
        counter.textContent = field.querySelectorAll('input[type="checkbox"]:checked').length;
    });
});
