(() => {
    const root = document.querySelector('[data-products-browser]');
    if (!root) return;

    const categorySelect = root.querySelector('[data-filter="category_id"]');
    const pills = Array.from(root.querySelectorAll('[data-category-pill]'));
    const syncCategoryPills = () => {
        if (!categorySelect) return;
        const selected = categorySelect.value || '0';
        pills.forEach((pill) => {
            const active = pill.getAttribute('data-category-pill') === selected;
            pill.classList.toggle('is-active', active);
            pill.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    pills.forEach((pill) => {
        pill.addEventListener('click', () => {
            if (!categorySelect) return;
            categorySelect.value = pill.getAttribute('data-category-pill') || '0';
            syncCategoryPills();
            categorySelect.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
    root.addEventListener('change', (event) => {
        if (event.target === categorySelect) syncCategoryPills();
    });
    window.addEventListener('popstate', syncCategoryPills);
    syncCategoryPills();

    const panelStart = root.querySelector('[data-add-product-panel]');
    if (panelStart) {
        panelStart.addEventListener('click', () => {
            const trigger = root.querySelector('[data-add-product]');
            if (trigger) trigger.click();
        });
    }
})();
