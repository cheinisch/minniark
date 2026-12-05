(() => {
    const editor = document.getElementById('editor');
    const preview = document.getElementById('preview');
    const stats = document.getElementById('stats');

    const previewPanel = document.getElementById('previewPanel');
    const editorLayout = document.getElementById('editorLayout');
    const togglePreviewBtn = document.getElementById('togglePreview');

    const libraryBackdrop = document.getElementById('libraryBackdrop');
    const openLibraryBtn = document.getElementById('openLibrary');
    const closeLibraryBtn = document.getElementById('closeLibrary');
    const cancelLibraryBtn = document.getElementById('cancelLibrary');

    if (!editor) return;

    let previewVisible = false;

    // ── Theme ────────────────────────────────────────────────────────────────
    const editorRoot  = editor.closest('[data-md-theme]');
    const themeMode   = editorRoot?.dataset.mdTheme || 'auto';
    const showToggle  = editorRoot?.dataset.mdThemeToggle !== 'false';
    const themeSync   = editorRoot?.dataset.mdThemeSync || null; // e.g. 'class:dark' | 'data-bs-theme:dark'
    const toggleBtn   = document.getElementById('md-theme-toggle');
    const MANUAL_KEY  = 'md-editor-manual-theme';

    // Parse themeSync format: 'attribute:dark-value' or 'class:dark-class'
    let syncAttr  = null; // attribute name or 'class'
    let syncValue = null; // the dark value/class to watch for

    if (themeSync) {
        const colonIdx = themeSync.indexOf(':');
        if (colonIdx > 0) {
            syncAttr  = themeSync.slice(0, colonIdx).trim();
            syncValue = themeSync.slice(colonIdx + 1).trim();
        }
    }

    function detectExternalTheme() {
        if (!syncAttr || !syncValue) return null;
        const html = document.documentElement;
        if (syncAttr === 'class') {
            return html.classList.contains(syncValue) ? 'dark' : 'light';
        }
        return html.getAttribute(syncAttr) === syncValue ? 'dark' : 'light';
    }

    function resolveTheme() {
        if (themeMode === 'light') return 'light';
        if (themeMode === 'dark')  return 'dark';

        // auto + themeSync: follow external framework
        const external = detectExternalTheme();
        if (external !== null) return external;

        // auto without themeSync: no external signal → always light
        if (!syncAttr) return 'light';

        // Manual toggle override (sessionStorage)
        const manual = sessionStorage.getItem(MANUAL_KEY);
        if (manual) return manual;

        // System preference (only reached if themeSync is set but returned null somehow)
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        if (!editorRoot) return;
        editorRoot.dataset.mdResolvedTheme = theme;

        if (toggleBtn) {
            const sunIcon  = toggleBtn.querySelector('.md-theme-icon-sun');
            const moonIcon = toggleBtn.querySelector('.md-theme-icon-moon');
            // In dark mode → show sun (switch to light); in light mode → show moon (switch to dark)
            if (sunIcon)  sunIcon.style.display  = theme === 'dark'  ? '' : 'none';
            if (moonIcon) moonIcon.style.display = theme === 'light' ? '' : 'none';
            toggleBtn.setAttribute('aria-label',
                theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
        }
    }

    // Init — defer so page-level theme toggles (Tailwind class:dark etc.) have already run
    function initTheme() {
        applyTheme(resolveTheme());
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTheme);
    } else {
        // Already loaded — but yield one tick so inline scripts after renderFoot() finish first
        setTimeout(initTheme, 0);
    }

    // Toggle button (only meaningful in auto mode without external sync)
    if (toggleBtn) {
        if (themeMode === 'auto' && !syncAttr) {
            toggleBtn.addEventListener('click', () => {
                const current = editorRoot?.dataset.mdResolvedTheme || 'light';
                const next    = current === 'dark' ? 'light' : 'dark';
                sessionStorage.setItem(MANUAL_KEY, next);
                applyTheme(next);
            });
        } else {
            // Fixed theme or external sync → hide toggle
            toggleBtn.style.display = 'none';
        }
    }

    // MutationObserver — watch <html> for external framework theme changes
    if (syncAttr) {
        const observerTarget = document.documentElement;
        const observerConfig = syncAttr === 'class'
            ? { attributes: true, attributeFilter: ['class'] }
            : { attributes: true, attributeFilter: [syncAttr] };

        new MutationObserver(() => applyTheme(resolveTheme()))
            .observe(observerTarget, observerConfig);
    }

    // System preference change (auto mode, no external sync, no manual override)
    if (themeMode === 'auto' && !syncAttr) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            if (!sessionStorage.getItem(MANUAL_KEY)) {
                applyTheme(resolveTheme());
            }
        });
    }

    // ── Früh deklariert, damit applySnapshot darauf zugreifen kann ───────────
    const storageKey = editor.dataset.storageKey || null;
    let syncField    = null;

    // ── History (Undo / Redo) ────────────────────────────────────────────────
    const MAX_HISTORY = 200;
    let history      = [{ value: '', selStart: 0, selEnd: 0 }];
    let historyIndex = 0;
    let historyPaused = false;

    function snapshotHistory() {
        if (historyPaused) return;
        const snap = { value: editor.value, selStart: editor.selectionStart, selEnd: editor.selectionEnd };
        // Deduplizieren: gleicher Inhalt wie letzter Snapshot → überspringen
        if (history[historyIndex].value === snap.value) return;
        // Alles nach aktuellem Index verwerfen (neue Branch)
        history = history.slice(0, historyIndex + 1);
        history.push(snap);
        if (history.length > MAX_HISTORY) history.shift();
        historyIndex = history.length - 1;
    }

    function undo() {
        if (historyIndex <= 0) return;
        historyIndex--;
        applySnapshot(history[historyIndex]);
    }

    function redo() {
        if (historyIndex >= history.length - 1) return;
        historyIndex++;
        applySnapshot(history[historyIndex]);
    }

    function applySnapshot(snap) {
        historyPaused = true;
        editor.value = snap.value;
        editor.setSelectionRange(snap.selStart, snap.selEnd);
        historyPaused = false;
        updatePreview();
        syncToField();
        if (storageKey) localStorage.setItem(storageKey, editor.value);
    }

    function updatePreview() {
        const raw = editor.value || '';

        if (preview && window.marked && window.DOMPurify) {
            preview.innerHTML = DOMPurify.sanitize(marked.parse(raw));
        }

        if (stats) {
            const words = raw.trim().split(/\s+/).filter(Boolean).length;
            const chars = raw.length;
            const lines = raw.split('\n').length;
            stats.textContent = `${words} Wörter · ${chars} Zeichen · ${lines} Zeilen`;
        }
    }

    function syncToField() {
        if (syncField) {
            syncField.value = editor.value;
            syncField.textContent = editor.value;
        }
    }

    function replaceSelection(text, start, end, mode = 'end') {
        snapshotHistory();
        editor.focus();
        editor.setRangeText(text, start, end, mode);
        editor.dispatchEvent(new Event('input', { bubbles: true }));
        updatePreview();
    }

    function insertAround(before, after = before, placeholder = '') {
        const start = editor.selectionStart;
        const end = editor.selectionEnd;
        const selected = editor.value.substring(start, end) || placeholder;
        replaceSelection(before + selected + after, start, end, 'end');
    }

    function insertLine(prefix) {
        const value = editor.value;
        const start = editor.selectionStart;
        const end = editor.selectionEnd;

        const lineStart = value.lastIndexOf('\n', start - 1) + 1;

        let lineEnd;
        if (end > start && value[end - 1] === '\n') {
            lineEnd = end - 1;
        } else {
            const nextBreak = value.indexOf('\n', end);
            lineEnd = nextBreak === -1 ? value.length : nextBreak;
        }

        const selectedBlock = value.slice(lineStart, lineEnd);

        const updatedBlock = selectedBlock
            .split('\n')
            .map(line => {
                if (line.trim() === '') return line;
                if (line.startsWith(prefix)) return line;
                return prefix + line;
            })
            .join('\n');

        replaceSelection(updatedBlock, lineStart, lineEnd, 'select');
    }

    function insertLink() {
        const start = editor.selectionStart;
        const end = editor.selectionEnd;
        const selected = editor.value.substring(start, end) || 'Linktext';
        replaceSelection(`[${selected}](https://example.com)`, start, end, 'end');
    }

    function insertCodeBlock() {
        insertAround("```\n", "\n```", 'code');
    }

    function insertHR() {
        const start = editor.selectionStart;
        const before = start > 0 && editor.value[start - 1] !== '\n' ? '\n' : '';
        replaceSelection(before + '\n---\n\n', start, start, 'end');
    }

    function insertImageDialog() {
        const start = editor.selectionStart;
        const end   = editor.selectionEnd;
        const alt   = editor.value.substring(start, end) || 'Beschreibung';
        const url   = prompt('Bild-URL eingeben:');
        if (url === null || url.trim() === '') return;
        replaceSelection(`![${alt}](${url.trim()})`, start, end, 'end');
    }

    function insertImage() {
        if (!selectedSrcs.length) return;

        const text = selectedSrcs.map(({ src, name, type }) => {
            const label = name || src.split('/').pop();
            return (type === 'image' || IMAGE_EXTS.has(src.split('.').pop().toLowerCase()))
                ? `![${label}](${src})`
                : `[${label}](${src})`;
        }).join('\n');

        replaceSelection(text, start, end, 'end');
        hideLibrary();
    }

    function handleListContinuation(event) {
        if (event.key !== 'Enter') return;

        const start = editor.selectionStart;
        const end = editor.selectionEnd;

        if (start !== end) return;

        const value = editor.value;
        const lineStart = value.lastIndexOf('\n', start - 1) + 1;
        const currentLine = value.slice(lineStart, start);

        const unorderedMatch = currentLine.match(/^(\s*)-\s(.*)$/);
        const orderedMatch = currentLine.match(/^(\s*)(\d+)\.\s(.*)$/);

        if (!unorderedMatch && !orderedMatch) return;

        event.preventDefault();

        if (unorderedMatch) {
            const indent = unorderedMatch[1];
            const content = unorderedMatch[2];

            if (content.trim() === '') {
                replaceSelection('', lineStart, start, 'end');
            } else {
                replaceSelection('\n' + indent + '- ', start, end, 'end');
            }

            return;
        }

        if (orderedMatch) {
            const indent = orderedMatch[1];
            const number = Number(orderedMatch[2]);
            const content = orderedMatch[3];

            if (content.trim() === '') {
                replaceSelection('', lineStart, start, 'end');
            } else {
                replaceSelection('\n' + indent + (number + 1) + '. ', start, end, 'end');
            }
        }
    }

    document.querySelectorAll('[data-action]').forEach(button => {
        button.addEventListener('mousedown', event => {
            event.preventDefault();
        });

        button.addEventListener('click', () => {
            switch (button.dataset.action) {
                case 'bold':
                    insertAround('**', '**', 'fetter Text');
                    break;
                case 'italic':
                    insertAround('*', '*', 'kursiver Text');
                    break;
                case 'underline':
                    insertAround('<u>', '</u>', 'unterstrichener Text');
                    break;
                case 'h1':
                    insertLine('# ');
                    break;
                case 'h2':
                    insertLine('## ');
                    break;
                case 'h3':
                    insertLine('### ');
                    break;
                case 'strikethrough':
                    insertAround('~~', '~~', 'durchgestrichener Text');
                    break;
                case 'hr':
                    insertHR();
                    break;
                case 'image-url':
                    insertImageDialog();
                    break;
                case 'list':
                    insertLine('- ');
                    break;
                case 'quote':
                    insertLine('> ');
                    break;
                case 'code':
                    insertCodeBlock();
                    break;
                case 'link':
                    insertLink();
                    break;
                case 'insert-image':
                    insertImage();
                    break;
            }
        });
    });

    if (togglePreviewBtn && previewPanel && editorLayout) {
        togglePreviewBtn.addEventListener('click', () => {
            previewVisible = !previewVisible;

            if (previewVisible) {
                previewPanel.classList.remove('hidden');
                previewPanel.classList.add('flex');
                editorLayout.classList.remove('lg:grid-cols-1');
                editorLayout.classList.add('lg:grid-cols-2');
                togglePreviewBtn.textContent = 'Vorschau ausblenden';
            } else {
                previewPanel.classList.add('hidden');
                previewPanel.classList.remove('flex');
                editorLayout.classList.remove('lg:grid-cols-2');
                editorLayout.classList.add('lg:grid-cols-1');
                togglePreviewBtn.textContent = 'Vorschau anzeigen';
            }
        });
    }

    function showLibrary() {
        if (!libraryBackdrop) return;
        libraryBackdrop.classList.remove('hidden');
        libraryBackdrop.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        initLibrary();
    }

    function hideLibrary() {
        if (!libraryBackdrop) return;
        libraryBackdrop.classList.add('hidden');
        libraryBackdrop.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    // ── Bildbibliothek ───────────────────────────────────────────────────────

    const libraryNav         = document.getElementById('libraryNav');
    const libraryGrid        = document.getElementById('libraryGrid');
    const libraryGridWrapper = document.getElementById('libraryGridWrapper');
    const libraryDropOverlay = document.getElementById('libraryDropOverlay');
    const libraryFileInput   = document.getElementById('libraryFileInput');
    const libraryCountEl     = document.getElementById('librarySelectionCount');
    const libraryMaxUploadEl = document.getElementById('libraryMaxUpload');
    const librarySearchEl    = document.getElementById('librarySearch');
    const insertImageBtn     = document.querySelector('[data-action="insert-image"]');

    const libraryConfig = (() => {
        try { return JSON.parse(libraryBackdrop?.dataset.library || '[]'); }
        catch { return []; }
    })();

    const maxUploadLabel = libraryBackdrop?.dataset.maxUpload
        ? `· Max. ${libraryBackdrop.dataset.maxUpload} pro Datei`
        : null;

    let activeDir      = null;
    let allImages      = [];
    let selectedSrcs   = [];
    let libraryInited  = false;

    function initLibrary() {
        if (libraryInited) return;
        libraryInited = true;

        renderLibraryNav();

        if (libraryConfig.length) {
            loadImages(libraryConfig[0]);
        } else {
            setGridEmpty('Keine Verzeichnisse konfiguriert.');
        }
    }

    function renderLibraryNav() {
        if (!libraryNav) return;
        libraryNav.innerHTML = '';

        libraryConfig.forEach((dir, i) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = dir.name;
            btn.className = i === 0
                ? 'w-full rounded-xl bg-white px-3 py-2 text-left font-medium shadow-sm ring-1 ring-slate-200'
                : 'w-full rounded-xl px-3 py-2 text-left text-slate-600 hover:bg-white';

            btn.addEventListener('click', () => {
                libraryNav.querySelectorAll('button').forEach(b => {
                    b.className = 'w-full rounded-xl px-3 py-2 text-left text-slate-600 hover:bg-white';
                });
                btn.className = 'w-full rounded-xl bg-white px-3 py-2 text-left font-medium shadow-sm ring-1 ring-slate-200';
                loadImages(dir);
            });

            libraryNav.appendChild(btn);
        });
    }

    async function loadImages(dir) {
        activeDir = dir;
        selectedSrcs = [];
        updateInsertBtn();
        setupDropZone(dir);

        // Max-Upload-Größe im Footer anzeigen
        if (libraryMaxUploadEl) {
            if (dir.upload && maxUploadLabel) {
                libraryMaxUploadEl.textContent = maxUploadLabel;
                libraryMaxUploadEl.classList.remove('hidden');
            } else {
                libraryMaxUploadEl.classList.add('hidden');
            }
        }

        if (!libraryGrid) return;
        libraryGrid.innerHTML = `
            <div class="col-span-full flex items-center justify-center py-16 text-slate-400 text-sm">
                Lade …
            </div>`;

        const url = dir.recursive
            ? dir.path + (dir.path.includes('?') ? '&' : '?') + 'recursive=1'
            : dir.path;

        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (res.status === 404) {
                setGridMessage('Verzeichnis existiert nicht.', 'text-red-400');
                return;
            }
            if (!res.ok) throw new Error(res.statusText);
            allImages = await res.json();
            renderGrid(allImages);
        } catch {
            setGridEmpty('Bilder konnten nicht geladen werden.');
        }
    }

    function createUploadTile() {
        const label = document.createElement('label');
        label.htmlFor = 'libraryFileInput';
        label.className = 'flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-200 bg-white text-slate-400 transition-colors hover:border-blue-400 hover:bg-blue-50 hover:text-blue-500';
        label.style.aspectRatio = '4/3';
        label.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="17 8 12 3 7 8"/>
                <line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
            <span class="text-xs font-medium">Hochladen</span>`;
        return label;
    }

    const IMAGE_EXTS = new Set(['jpg','jpeg','png','gif','webp','avif','svg']);

    function isImageFile(file) {
        return file.type === 'image' || IMAGE_EXTS.has(file.src.split('.').pop().toLowerCase());
    }

    function renderGrid(images) {
        if (!libraryGrid) return;
        libraryGrid.innerHTML = '';

        if (activeDir?.upload) {
            libraryGrid.appendChild(createUploadTile());
        }

        if (!images.length) {
            const msg = document.createElement('div');
            msg.className = 'col-span-full flex items-center justify-center py-8 text-slate-400 text-sm text-center';
            msg.textContent = activeDir?.upload
                ? 'Noch keine Dateien. Hochladen oder hierher ziehen.'
                : 'Keine Dateien in diesem Verzeichnis.';
            libraryGrid.appendChild(msg);
            return;
        }

        images.forEach(file => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.src = file.src;
            btn.className = 'overflow-hidden rounded-2xl border border-slate-200 bg-white text-left shadow-sm transition-all hover:border-blue-300';

            // Thumbnail
            const thumb = document.createElement('div');
            thumb.className = 'aspect-video overflow-hidden bg-slate-100 flex items-center justify-center';

            if (isImageFile(file)) {
                const img = document.createElement('img');
                img.src = file.src;
                img.alt = file.name;
                img.className = 'h-full w-full object-cover';
                thumb.appendChild(img);
            } else {
                const ext = file.src.split('.').pop().toUpperCase();
                thumb.innerHTML = `<span class="text-xl font-mono font-bold text-slate-300">.${ext}</span>`;
            }

            const info = document.createElement('div');
            info.className = 'p-3';
            info.innerHTML = `<p class="truncate text-sm font-semibold">${file.name}</p>`
                + (file.width ? `<p class="text-xs text-slate-500">${file.width} × ${file.height}</p>` : '');

            btn.appendChild(thumb);
            btn.appendChild(info);

            btn.addEventListener('click', () => {
                const idx = selectedSrcs.findIndex(s => s.src === file.src);
                if (idx === -1) {
                    selectedSrcs.push({ src: file.src, name: file.name, type: file.type });
                    btn.classList.add('border-2', 'border-blue-500');
                    btn.classList.remove('border', 'border-slate-200');
                } else {
                    selectedSrcs.splice(idx, 1);
                    btn.classList.remove('border-2', 'border-blue-500');
                    btn.classList.add('border', 'border-slate-200');
                }
                updateInsertBtn();
            });

            libraryGrid.appendChild(btn);
        });
    }

    function setGridEmpty(message) {
        setGridMessage(message);
    }

    function updateInsertBtn() {
        if (!libraryCountEl || !insertImageBtn) return;
        const n = selectedSrcs.length;
        libraryCountEl.textContent = n === 1 ? '1 Bild ausgewählt' : `${n} Bilder ausgewählt`;
        insertImageBtn.disabled = n === 0;
    }

    // Suche
    if (librarySearchEl) {
        librarySearchEl.addEventListener('input', () => {
            const q = librarySearchEl.value.trim().toLowerCase();
            renderGrid(q ? allImages.filter(i => i.name.toLowerCase().includes(q)) : allImages);
        });
    }

    // Upload per Datei-Dialog
    if (libraryFileInput) {
        libraryFileInput.addEventListener('change', async () => {
            const files = Array.from(libraryFileInput.files).filter(f => f.type.startsWith('image/'));
            if (files.length && activeDir?.upload) await uploadFiles(files, activeDir);
            libraryFileInput.value = '';
        });
    }

    // Drag & Drop Upload
    let dropZoneAbort = null;

    function setupDropZone(dir) {
        dropZoneAbort?.abort();
        dropZoneAbort = null;

        // Visuelle Hints zurücksetzen
        if (libraryGridWrapper) {
            libraryGridWrapper.style.outline = '';
            libraryGridWrapper.style.background = '';
        }
        if (libraryDropOverlay) {
            libraryDropOverlay.classList.add('hidden');
            libraryDropOverlay.classList.remove('flex');
        }

        if (!dir.upload || !libraryGridWrapper || !libraryDropOverlay) return;

        // Persistente Drop-Zone-Optik: subtiler gestrichelter Rahmen
        libraryGridWrapper.style.outline = '2px dashed #cbd5e1'; // slate-300
        libraryGridWrapper.style.outlineOffset = '-6px';
        libraryGridWrapper.style.borderRadius = '1rem';

        dropZoneAbort = new AbortController();
        const { signal } = dropZoneAbort;
        let depth = 0;

        libraryGridWrapper.addEventListener('dragenter', e => {
            e.preventDefault();
            if (++depth === 1) {
                libraryGridWrapper.style.outline = '2px dashed #60a5fa'; // blue-400
                libraryGridWrapper.style.background = 'rgba(239,246,255,0.6)';
                libraryDropOverlay.classList.remove('hidden');
                libraryDropOverlay.classList.add('flex');
            }
        }, { signal });

        libraryGridWrapper.addEventListener('dragleave', () => {
            if (--depth === 0) {
                libraryGridWrapper.style.outline = '2px dashed #cbd5e1';
                libraryGridWrapper.style.background = '';
                libraryDropOverlay.classList.add('hidden');
                libraryDropOverlay.classList.remove('flex');
            }
        }, { signal });

        libraryGridWrapper.addEventListener('dragover', e => e.preventDefault(), { signal });

        libraryGridWrapper.addEventListener('drop', async e => {
            e.preventDefault();
            depth = 0;
            libraryGridWrapper.style.outline = '2px dashed #cbd5e1';
            libraryGridWrapper.style.background = '';
            libraryDropOverlay.classList.add('hidden');
            libraryDropOverlay.classList.remove('flex');

            const files = Array.from(e.dataTransfer.files).filter(f => f.type.startsWith('image/'));
            if (files.length) await uploadFiles(files, dir);
        }, { signal });
    }

    async function uploadFiles(files, dir) {
        if (!libraryGrid) return;

        // Dateigröße clientseitig vorab prüfen
        const maxBytes = parseIniSize(libraryBackdrop?.dataset.maxUpload || '');
        const oversized = maxBytes > 0 ? files.filter(f => f.size > maxBytes) : [];

        if (oversized.length) {
            const names = oversized.map(f => f.name).join(', ');
            setGridMessage(`⚠ Zu groß (${libraryBackdrop.dataset.maxUpload}): ${names}`, 'text-amber-500');
            await new Promise(r => setTimeout(r, 2500));
            files = files.filter(f => f.size <= maxBytes);
            if (!files.length) { await loadImages(dir); return; }
        }

        // Fortschrittsanzeige
        setGridMessage(`Lade ${files.length} Datei${files.length > 1 ? 'en' : ''} hoch …`, 'text-slate-400');

        const results = await Promise.allSettled(
            files.map(file => {
                const fd = new FormData();
                fd.append('file', file);
                return fetch(dir.path, { method: 'POST', body: fd })
                    .then(r => r.ok ? r.json() : r.json().then(d => Promise.reject(d.error || r.statusText)));
            })
        );

        const failed = results.filter(r => r.status === 'rejected');
        if (failed.length) {
            const msg = failed.map(r => r.reason).join(' · ');
            setGridMessage(`⚠ ${failed.length} Fehler: ${msg}`, 'text-red-500');
            await new Promise(r => setTimeout(r, 3000));
        }

        await loadImages(dir);
    }

    function parseIniSize(str) {
        if (!str) return 0;
        const n = parseFloat(str);
        const u = str.slice(-1).toLowerCase();
        return u === 'g' ? n * 1073741824 : u === 'm' ? n * 1048576 : u === 'k' ? n * 1024 : n;
    }

    function setGridMessage(text, colorClass = 'text-slate-400') {
        if (!libraryGrid) return;
        libraryGrid.innerHTML = `<div class="col-span-full flex items-center justify-center py-16 text-sm text-center ${colorClass}">${text}</div>`;
    }

    if (openLibraryBtn) openLibraryBtn.addEventListener('click', showLibrary);
    if (closeLibraryBtn) closeLibraryBtn.addEventListener('click', hideLibrary);
    if (cancelLibraryBtn) cancelLibraryBtn.addEventListener('click', hideLibrary);

    if (libraryBackdrop) {
        libraryBackdrop.addEventListener('click', event => {
            if (event.target === libraryBackdrop) hideLibrary();
        });
    }

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') hideLibrary();

        const ctrl = event.ctrlKey || event.metaKey;
        const key  = event.key.toLowerCase();

        if (ctrl && key === 'b') {
            event.preventDefault();
            insertAround('**', '**', 'fetter Text');
        }
        if (ctrl && key === 'i') {
            event.preventDefault();
            insertAround('*', '*', 'kursiver Text');
        }
        if (ctrl && key === 'u') {
            event.preventDefault();
            insertAround('<u>', '</u>', 'unterstrichener Text');
        }

        // Undo / Redo
        if (ctrl && key === 'z' && !event.shiftKey) {
            event.preventDefault();
            undo();
        }
        if (ctrl && (key === 'y' || (key === 'z' && event.shiftKey))) {
            event.preventDefault();
            redo();
        }

        // Ctrl+S → Form submit oder CustomEvent
        if (ctrl && key === 's') {
            event.preventDefault();
            editor.dispatchEvent(new CustomEvent('md-save', { bubbles: true, detail: { value: editor.value } }));
            const form = editor.closest('form');
            if (form) form.requestSubmit();
        }
    });

    editor.addEventListener('keydown', handleListContinuation);
    editor.addEventListener('input', updatePreview);

    // Tab → Einrücken, Shift+Tab → Ausrücken (statt Fokus-Wechsel)
    editor.addEventListener('keydown', event => {
        if (event.key !== 'Tab') return;
        event.preventDefault();

        const start = editor.selectionStart;
        const end   = editor.selectionEnd;
        const value = editor.value;
        const TAB   = '    '; // 4 Leerzeichen

        if (start === end) {
            // Kein Block-Selection: einfach einrücken
            replaceSelection(TAB, start, end, 'end');
            return;
        }

        // Mehrere Zeilen markiert → Block-Indent / -Outdent
        const lineStart = value.lastIndexOf('\n', start - 1) + 1;
        const block     = value.slice(lineStart, end);

        const updated = block.split('\n').map(line => {
            if (event.shiftKey) {
                return line.startsWith(TAB) ? line.slice(4) : line.replace(/^ {1,3}/, '');
            }
            return TAB + line;
        }).join('\n');

        replaceSelection(updated, lineStart, end, 'select');
    });

    // ── Tabelle ──────────────────────────────────────────────────────────────

    const tableBtn      = document.getElementById('btn-table');
    const tablePopover  = document.getElementById('tablePopover');
    const tableInsert   = document.getElementById('tableInsert');
    const tableColsInput = document.getElementById('tableCols');
    const tableRowsInput = document.getElementById('tableRows');

    if (tableBtn && tablePopover) {
        tableBtn.addEventListener('click', e => {
            e.stopPropagation();
            tablePopover.classList.toggle('hidden');
            if (!tablePopover.classList.contains('hidden')) tableColsInput?.focus();
        });

        document.addEventListener('click', e => {
            if (!tablePopover.contains(e.target) && e.target !== tableBtn) {
                tablePopover.classList.add('hidden');
            }
        });

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') tablePopover.classList.add('hidden');
        });
    }

    if (tableInsert) {
        tableInsert.addEventListener('click', () => {
            const cols = Math.max(1, Math.min(10, parseInt(tableColsInput?.value) || 3));
            const rows = Math.max(1, Math.min(20, parseInt(tableRowsInput?.value) || 2));

            const header    = '| ' + Array.from({ length: cols }, (_, i) => `Spalte ${i + 1}`).join(' | ') + ' |';
            const separator = '| ' + Array(cols).fill('--------').join(' | ') + ' |';
            const row       = '| ' + Array(cols).fill('        ').join(' | ') + ' |';
            const table     = [header, separator, ...Array(rows).fill(row)].join('\n');

            const start  = editor.selectionStart;
            const before = start > 0 && editor.value[start - 1] !== '\n' ? '\n\n' : '';

            replaceSelection(before + table + '\n', start, start, 'end');
            tablePopover.classList.add('hidden');
            editor.focus();
        });
    }

    // ── localStorage ────────────────────────────────────────────────────────

    if (storageKey) {
        const saved = localStorage.getItem(storageKey);
        if (saved !== null) editor.value = saved;

        editor.addEventListener('input', () => {
            localStorage.setItem(storageKey, editor.value);
        });
    }

    // ── Sync-Feld ────────────────────────────────────────────────────────────

    const fieldId  = editor.dataset.fieldId || null;
    const mdSyncEl = document.querySelector('[data-md-sync]');

    if (fieldId) {
        const existing = document.getElementById(fieldId);
        if (existing) {
            syncField = existing;
            mdSyncEl?.remove();
        } else {
            if (mdSyncEl) {
                mdSyncEl.id = fieldId;
                syncField = mdSyncEl;
            }
        }
    }

    if (syncField) {
        if (syncField.value !== '') editor.value = syncField.value;

        editor.addEventListener('input', () => {
            syncField.value = editor.value;
            syncField.textContent = editor.value;
        });
    }

    // ── History-Snapshots bei normalen Eingaben ──────────────────────────────
    editor.addEventListener('input', snapshotHistory);

    updatePreview();
})();