// editor.php: upload button of the Markdown editor and the images of the page folder
(() => {
    const config = document.getElementById('pageMedia');
    if (!config) return;

    const text = config.dataset;
    const page = text.page;
    const api = 'backend_api/page_media.php';
    const grid = document.getElementById('pageImages');
    const dialog = document.getElementById('uploadDialog');
    const fileInput = document.getElementById('uploadFile');
    const dropZone = document.getElementById('pageDrop');
    const preview = file => `${api}?page=${encodeURIComponent(page)}&file=${encodeURIComponent(file)}`;
    let editor = null;

    // file names are cleaned on upload; encoding covers files copied into the folder by hand
    const markdown = file => `![](${encodeURIComponent(file).replace(/\(/g, '%28').replace(/\)/g, '%29')})`;
    const insert = value => (editor ?? document.querySelector('[data-md-editor]').mdEditor).insert(value);

    async function send(url, body) {
        const response = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json' } });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.success !== true) throw new Error(data.error || response.statusText);
        return data;
    }

    async function toPage(file) {
        const body = new FormData();
        body.append('page', page);
        body.append('file', file);
        return markdown((await send(api, body)).file);
    }

    async function toLibrary(file) {
        const body = new FormData();
        body.append('file', file);
        const data = await send('../api/upload.php', body);
        const extension = data.filename.split('.').pop();
        return `![](/cache/images/${data.guid}_L.${extension})`;
    }

    async function upload(files, target, insertAfter) {
        for (const file of files) {
            try {
                const value = await target(file);
                if (insertAfter) insert(value + '\n');
            } catch (error) {
                alert(`${text.failed} ${file.name}: ${error.message}`);
            }
        }
        refresh();
    }

    async function refresh() {
        if (!page || !grid) return;
        const response = await fetch(`${api}?page=${encodeURIComponent(page)}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const { images } = await response.json();

        grid.replaceChildren(...images.map(file => {
            const item = document.getElementById('pageImageTemplate').content.firstElementChild.cloneNode(true);
            const img = item.querySelector('img');
            img.src = preview(file);
            img.alt = file;
            item.querySelector('[data-name]').textContent = file;
            item.querySelector('[data-insert]').addEventListener('click', () => insert(markdown(file) + '\n'));
            item.querySelector('[data-delete]').addEventListener('click', async () => {
                if (!confirm(`${text.confirm} ${file}`)) return;
                const body = new FormData();
                body.append('page', page);
                body.append('action', 'delete');
                body.append('file', file);
                try { await send(api, body); } catch (error) { alert(error.message); }
                refresh();
            });
            return item;
        }));
        document.getElementById('pageImagesEmpty').hidden = images.length > 0;
    }

    // registered before the editor initialises itself on DOMContentLoaded
    window.MinniarkMarkdownEditor.register('upload', {
        label: '⬆',
        title: text.upload,
        action: instance => { editor = instance; fileInput.value = ''; dialog.showModal(); },
    });

    dialog.querySelectorAll('[data-target]').forEach(button => button.addEventListener('click', () => {
        const files = [...fileInput.files];
        if (!files.length) return fileInput.reportValidity();
        dialog.close();
        upload(files, button.dataset.target === 'page' ? toPage : toLibrary, true);
    }));

    if (dropZone) {
        const picker = dropZone.querySelector('input[type="file"]');
        picker.addEventListener('change', () => { upload([...picker.files], toPage, false); picker.value = ''; });
        ['dragover', 'drop'].forEach(type => dropZone.addEventListener(type, event => {
            event.preventDefault();
            if (type === 'drop') upload([...event.dataTransfer.files], toPage, false);
        }));
        refresh();
    }
})();
