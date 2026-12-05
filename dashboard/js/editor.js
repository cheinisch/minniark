// editor.php: folder name from the title (new pages only) and cover image picker
(() => {
    const title = document.getElementById('title');
    const slug = document.getElementById('slug');
    const umlauts = { 'ä': 'ae', 'ö': 'oe', 'ü': 'ue', 'ß': 'ss' };
    const slugify = text => text.toLowerCase()
        .replace(/[äöüß]/g, c => umlauts[c])
        .normalize('NFD').replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');

    // the folder name only follows the title while it is empty or generated; existing pages keep theirs
    let typed = slug.value !== '';
    slug.addEventListener('input', () => { typed = slug.value !== ''; });
    title.addEventListener('input', () => { if (!typed) slug.value = slugify(title.value); });
    document.getElementById('syncSlug').addEventListener('click', () => {
        slug.value = slugify(title.value) || slug.value;
    });

    const dialog = document.getElementById('coverDialog');
    const cover = document.getElementById('cover');
    const preview = document.getElementById('coverPreview');

    document.getElementById('chooseCover').addEventListener('click', () => dialog.showModal());
    document.getElementById('removeCover').addEventListener('click', () => {
        cover.value = '';
        preview.src = 'img/placeholder.png';
    });
    dialog.querySelectorAll('[data-image]').forEach(button => button.addEventListener('click', () => {
        cover.value = button.dataset.image;
        preview.src = button.querySelector('img').src;
        dialog.close();
    }));
})();

// Tabs: all panels belong to one form, so switching keeps unsaved input
(() => {
    const tabs = [...document.querySelectorAll('[role="tab"]')];
    const show = tab => tabs.forEach(other => {
        other.setAttribute('aria-selected', String(other === tab));
        document.getElementById(other.getAttribute('aria-controls')).hidden = other !== tab;
    });
    tabs.forEach(tab => tab.addEventListener('click', () => show(tab)));

    // jump to the tab holding a field the browser rejects
    document.getElementById('editorForm').addEventListener('invalid', event => {
        const panel = event.target.closest('[role="tabpanel"]');
        if (panel) show(document.getElementById(panel.getAttribute('aria-labelledby')));
    }, true);
})();

// Theme blueprints: only the fields of the selected layout are shown and submitted
(() => {
    const select = document.querySelector('select[name="template"]');
    const sets = [...document.querySelectorAll('[data-blueprint]')];
    if (!select) return;

    select.addEventListener('change', () => sets.forEach(set => {
        const active = set.dataset.blueprint === (select.value || set.dataset.defaultLayout);
        set.hidden = set.disabled = !active;
    }));
})();
