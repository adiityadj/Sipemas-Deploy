document.querySelectorAll('[data-report-taxonomy]').forEach(fields => {
    const category = fields.querySelector('[name="category"]');
    const subcategory = fields.querySelector('[name="subcategory"]');
    const hint = fields.querySelector('[data-report-example]');
    const placeholder = subcategory.options[0];
    const groups = new Map(Array.from(subcategory.querySelectorAll('optgroup'), group => [
        group.dataset.reportCategory,
        group,
    ]));

    function updateExample() {
        const example = subcategory.selectedOptions[0]?.dataset.example;
        hint.textContent = example || 'Pilih subkategori yang sesuai dengan kategori.';
    }

    function filterSubcategories() {
        const previous = subcategory.value;
        const group = groups.get(category.value);
        placeholder.textContent = group ? 'Pilih subkategori' : 'Pilih kategori terlebih dahulu';
        subcategory.replaceChildren(placeholder);
        if (group) {
            subcategory.append(group);
        }
        subcategory.disabled = !group;
        subcategory.value = previous;
        if (subcategory.selectedIndex < 0) {
            subcategory.selectedIndex = 0;
        }
        updateExample();
    }

    category.addEventListener('change', filterSubcategories);
    subcategory.addEventListener('change', updateExample);
    filterSubcategories();
});
