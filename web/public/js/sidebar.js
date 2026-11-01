(() => {
    'use strict';

    const button = document.getElementById('sidebar-toggle');
    const content = document.getElementById('sidebar-content');
    if (!button || !content) return;

    const groups = [...content.querySelectorAll('details[data-nav-group]')];
    const storageKey = 'rag-kurikulum.sidebar.v1';
    let saved = {};
    try {
        const value = JSON.parse(sessionStorage.getItem(storageKey));
        if (value && typeof value === 'object' && !Array.isArray(value)) saved = value;
    } catch {
        // Navigasi tetap berfungsi bila penyimpanan browser diblokir atau rusak.
    }
    for (const group of groups) {
        if (group.dataset.navActive === 'true') {
            group.open = true;
        } else if (typeof saved[group.dataset.navGroup] === 'boolean') {
            group.open = saved[group.dataset.navGroup];
        }
        group.addEventListener('toggle', () => {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify(Object.fromEntries(
                    groups.map(item => [item.dataset.navGroup, item.open])
                )));
            } catch {
                // Preferensi opsional; jangan menghalangi akses menu.
            }
        });
    }

    const mobile = matchMedia('(max-width: 860px)');
    const render = (open, returnFocus = false) => {
        const visible = !mobile.matches || open;
        const focusInside = content.contains(document.activeElement);
        content.hidden = !visible;
        button.setAttribute('aria-expanded', String(visible));
        if (!visible && (focusInside || returnFocus)) button.focus();
    };
    button.addEventListener('click', () => render(content.hidden));
    content.addEventListener('click', event => {
        if (mobile.matches && event.target.closest('a')) render(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && mobile.matches && !content.hidden) {
            event.preventDefault();
            render(false, true);
        }
    });
    mobile.addEventListener('change', () => render(false));
    render(false);
    button.hidden = false;
})();
