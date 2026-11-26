for (const section of document.querySelectorAll('[data-appearance-media]')) {
    const fileInput = section.querySelector('input[type="file"]');
    const removeInput = section.querySelector('input[type="checkbox"]');
    const preview = section.querySelector('[data-image-preview]');
    const fallback = section.querySelector('[data-image-fallback]');
    const original = preview.getAttribute('src');
    let localUrl;

    const updatePreview = () => {
        if (localUrl) URL.revokeObjectURL(localUrl);

        const file = fileInput.files[0];
        localUrl = file ? URL.createObjectURL(file) : null;
        const source = localUrl || (removeInput?.checked ? null : original);
        if (source) {
            preview.src = source;
        } else {
            preview.removeAttribute('src');
        }
        preview.hidden = !source;
        if (fallback) fallback.hidden = Boolean(source);
    };

    fileInput.addEventListener('change', () => {
        if (fileInput.files.length && removeInput) removeInput.checked = false;
        updatePreview();
    });
    removeInput?.addEventListener('change', () => {
        if (removeInput.checked) fileInput.value = '';
        updatePreview();
    });
}
