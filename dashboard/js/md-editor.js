/**
 * md-editor.js - attaches the Markdown editor to existing textareas.
 *
 *   <div data-md-editor data-toolbar='["bold","|","preview"]' data-images="/images.json">
 *     <textarea name="content"></textarea>
 *   </div>
 *
 * The textarea stays the form field. data-images is optional and returns
 * [{"src": "...", "name": "..."}]. marked and DOMPurify are loaded on demand.
 *
 * Own buttons are registered before the page has loaded and then listed in data-toolbar:
 *   MinniarkMarkdownEditor.register('name', {label: '+', title: 'Tooltip', action: editor => editor.insert('text')});
 * data-base (optional) is put in front of relative image names in the preview.
 */
(function () {
    'use strict';

    const CDN = {
        marked: 'https://cdn.jsdelivr.net/npm/marked/marked.min.js',
        DOMPurify: 'https://cdn.jsdelivr.net/npm/dompurify@3.1.7/dist/purify.min.js',
    };
    const DEFAULT_TOOLBAR = ['bold', 'italic', 'heading', '|', 'quote', 'unordered-list', 'ordered-list',
        'link', 'image', '|', 'preview', 'fullscreen'];
    const BUTTONS = {
        'bold': ['B', 'Bold (Ctrl+B)'],
        'italic': ['I', 'Italic (Ctrl+I)'],
        'heading': ['H', 'Heading'],
        'quote': ['”', 'Quote'],
        'unordered-list': ['•', 'List'],
        'ordered-list': ['1.', 'Numbered list'],
        'link': ['🔗', 'Link'],
        'image': ['🖼', 'Image'],
        'preview': ['👁', 'Preview'],
        'fullscreen': ['⛶', 'Fullscreen'],
    };
    const loading = {};

    function load(name) {
        if (window[name]) return Promise.resolve();
        loading[name] ??= new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = CDN[name];
            script.onload = resolve;
            script.onerror = () => { delete loading[name]; reject(new Error('Could not load ' + name)); };
            document.head.appendChild(script);
        });
        return loading[name];
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text;
        return node;
    }

    function init(wrap) {
        if (!wrap || wrap.mdEditor) return wrap?.mdEditor;
        const area = wrap.querySelector('textarea');
        if (!area) return null;

        let toolbar = DEFAULT_TOOLBAR;
        try {
            if (wrap.dataset.toolbar) toolbar = JSON.parse(wrap.dataset.toolbar);
        } catch (e) {
            console.warn('md-editor: invalid data-toolbar', e);
        }

        wrap.classList.add('mde');
        const bar = el('div', 'mde-toolbar');
        const body = el('div', 'mde-body');
        const preview = el('div', 'mde-preview');
        area.classList.add('mde-input');
        area.before(bar, body);
        body.append(area, preview);

        function changed() {
            area.dispatchEvent(new Event('input', { bubbles: true }));
        }

        // setRangeText keeps the textarea as the single source of truth
        function replace(text, start = area.selectionStart, end = area.selectionEnd) {
            area.focus();
            area.setRangeText(text, start, end, 'end');
            changed();
        }

        function surround(mark, placeholder) {
            const selected = area.value.slice(area.selectionStart, area.selectionEnd) || placeholder;
            replace(mark + selected + mark);
        }

        function prefixLines(prefix) {
            const start = area.value.lastIndexOf('\n', area.selectionStart - 1) + 1;
            let end = area.value.indexOf('\n', area.selectionEnd);
            if (end === -1) end = area.value.length;
            const lines = area.value.slice(start, end).split('\n');
            replace(lines.map((line, i) => (typeof prefix === 'function' ? prefix(i) : prefix) + line).join('\n'), start, end);
        }

        async function render() {
            if (!wrap.classList.contains('mde-show-preview')) return;
            try {
                await Promise.all([load('marked'), load('DOMPurify')]);
                preview.innerHTML = window.DOMPurify.sanitize(window.marked.parse(area.value));
                if (wrap.dataset.base) preview.querySelectorAll('img').forEach(img => {
                    const src = img.getAttribute('src') || '';
                    if (src && !/^([a-z]+:|\/|\.)/i.test(src)) img.src = wrap.dataset.base + src;
                });
            } catch (e) {
                preview.textContent = e.message;
            }
        }

        function insertImageUrl() {
            const url = window.prompt('Image URL');
            if (url) replace('![](' + url.trim() + ')');
        }

        async function pickImage() {
            if (!wrap.dataset.images) return insertImageUrl();

            const dialog = el('dialog', 'mde-dialog');
            const grid = el('div', 'mde-grid');
            const close = el('button', 'mde-btn', '✕');
            close.type = 'button';
            close.onclick = () => dialog.close();
            dialog.append(close, grid);
            dialog.addEventListener('close', () => dialog.remove());
            document.body.appendChild(dialog);
            dialog.showModal();

            try {
                const response = await fetch(wrap.dataset.images, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error(response.statusText);
                const images = await response.json();
                if (!images.length) grid.textContent = 'No images found.';

                images.forEach(image => {
                    const button = el('button', 'mde-thumb');
                    button.type = 'button';
                    button.title = image.name;
                    const img = el('img');
                    img.src = image.src;
                    img.alt = image.name;
                    img.loading = 'lazy';
                    button.appendChild(img);
                    button.onclick = () => {
                        dialog.close();
                        replace('![' + String(image.name).replace(/[\[\]]/g, '') + '](' + encodeURI(image.src) + ')');
                    };
                    grid.appendChild(button);
                });
            } catch (e) {
                grid.textContent = 'Images could not be loaded.';
            }
        }

        const actions = {
            'bold': () => surround('**', 'text'),
            'italic': () => surround('*', 'text'),
            'heading': () => prefixLines('## '),
            'quote': () => prefixLines('> '),
            'unordered-list': () => prefixLines('- '),
            'ordered-list': () => prefixLines(i => (i + 1) + '. '),
            'link': () => replace('[' + (area.value.slice(area.selectionStart, area.selectionEnd) || 'text') + '](https://)'),
            'image': pickImage,
            'preview': () => { wrap.classList.toggle('mde-show-preview'); render(); },
            'fullscreen': () => wrap.classList.toggle('mde-fullscreen'),
        };

        toolbar.forEach(name => {
            if (name === '|') return bar.appendChild(el('span', 'mde-separator'));
            const own = custom[name];
            if (!BUTTONS[name] && !own) return;
            const [label, title] = own ? [own.label, own.title] : BUTTONS[name];
            const button = el('button', 'mde-btn mde-btn-' + name, label);
            button.type = 'button';
            button.title = title;
            button.setAttribute('aria-label', title);
            button.onclick = own ? () => own.action(wrap.mdEditor) : actions[name];
            bar.appendChild(button);
        });

        area.addEventListener('input', render);
        area.addEventListener('keydown', event => {
            const key = event.key.toLowerCase();
            if ((event.ctrlKey || event.metaKey) && (key === 'b' || key === 'i')) {
                event.preventDefault();
                actions[key === 'b' ? 'bold' : 'italic']();
            }
            if (key === 'escape') wrap.classList.remove('mde-fullscreen');
        });

        wrap.mdEditor = {
            insert: (text) => replace(text),
            value: (text) => {
                if (text === undefined) return area.value;
                area.value = text;
                changed();
                return text;
            },
        };
        return wrap.mdEditor;
    }

    const custom = {};

    function register(name, button) {
        custom[name] = button;
    }

    function initAll() {
        document.querySelectorAll('[data-md-editor]').forEach(init);
    }

    window.MinniarkMarkdownEditor = { init, initAll, register };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
