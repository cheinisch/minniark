// Page tree on new-pages.php: collapse branches and filter by title or URL
(() => {
    const rows = [...document.querySelectorAll('#pageTree li')];
    const byRoute = new Map(rows.map(row => [row.dataset.route, row]));
    const search = document.getElementById('pageSearch');
    const collapsed = new Set();

    const ancestors = row => {
        const list = [];
        for (let parent = byRoute.get(row.dataset.parent); parent; parent = byRoute.get(parent.dataset.parent)) {
            list.push(parent);
        }
        return list;
    };

    const render = () => {
        const term = search.value.trim().toLowerCase();
        // a search shows matches together with their parents, ignoring collapsed branches
        const matches = new Set();
        if (term) {
            rows.filter(row => row.dataset.text.includes(term))
                .forEach(row => [row, ...ancestors(row)].forEach(r => matches.add(r)));
        }
        rows.forEach(row => {
            const visible = term ? matches.has(row) : !ancestors(row).some(r => collapsed.has(r));
            row.style.display = visible ? '' : 'none';
            const toggle = row.querySelector('[data-toggle]');
            if (toggle) {
                toggle.textContent = collapsed.has(row) ? '▸' : '▾';
                toggle.setAttribute('aria-expanded', String(!collapsed.has(row)));
            }
        });
    };

    rows.forEach(row => row.querySelector('[data-toggle]')?.addEventListener('click', () => {
        collapsed.has(row) ? collapsed.delete(row) : collapsed.add(row);
        render();
    }));
    document.getElementById('expandAll').addEventListener('click', () => { collapsed.clear(); render(); });
    document.getElementById('collapseAll').addEventListener('click', () => {
        rows.filter(row => row.querySelector('[data-toggle]')).forEach(row => collapsed.add(row));
        render();
    });
    search.addEventListener('input', render);
})();
