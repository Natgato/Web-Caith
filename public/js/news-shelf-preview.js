document.querySelectorAll('[data-shelf-preview]').forEach((preview) => {
    const form = preview.closest('form');
    const tile = preview.querySelector('.shelf-preview-item');
    const image = preview.querySelector('[data-preview-image]');
    const columns = form.elements.namedItem('shelf_columns');
    const rows = form.elements.namedItem('shelf_rows');
    [columns, rows].forEach((input) => { input.min = '1'; input.max = '4'; input.step = '1'; });
    const text = (name) => form.elements.namedItem(name)?.value.trim() || '';
    function update() {
        const width = Math.max(1, Math.min(4, Number.parseInt(columns.value, 10) || 1));
        const height = Math.max(1, Math.min(4, Number.parseInt(rows.value, 10) || 1));
        tile.dataset.shelfColumns = width;
        tile.dataset.shelfRows = height;
        preview.querySelector('[data-preview-size]').textContent = `${width} × ${height} · Orden ${text('sort_order') || '0'}`;
        preview.querySelector('[data-preview-title]').textContent = text('title') || 'Título de tu noticia';
        preview.querySelector('[data-preview-category]').textContent = text('category') || 'Categoría';
        preview.querySelector('[data-preview-excerpt]').textContent = text('excerpt');
        const media = form.elements.namedItem('media_id');
        const option = media?.selectedOptions[0];
        const src = option?.dataset.previewSrc || preview.dataset.fallback;
        if (image.getAttribute('src') !== src) image.src = src;
        image.alt = option?.dataset.previewSrc ? (option.dataset.previewAlt || text('title')) : 'Ilustración conceptual de referencia';
        preview.querySelectorAll('[data-shelf-preset]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.shelfPreset === `${width},${height}`));
        });
    }
    preview.querySelectorAll('[data-shelf-preset]').forEach((button) => {
        button.addEventListener('click', () => {
            [columns.value, rows.value] = button.dataset.shelfPreset.split(',');
            update();
        });
    });
    image.addEventListener('error', () => {
        if (image.getAttribute('src') !== preview.dataset.fallback) {
            image.src = preview.dataset.fallback;
            image.alt = 'Ilustración conceptual de referencia';
        }
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
});
