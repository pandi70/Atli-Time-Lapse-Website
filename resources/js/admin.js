function slugify(value) {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/(^-|-$)/g, '');
}

document.addEventListener('DOMContentLoaded', () => {
    // Auto-fill a slug field from its source (e.g. name -> slug) until the user edits the slug themselves.
    const source = document.querySelector('[data-slug-source]');
    const target = document.querySelector('[data-slug-target]');

    if (source && target) {
        let targetTouched = target.value.trim() !== '';

        target.addEventListener('input', () => {
            targetTouched = true;
        });

        source.addEventListener('input', () => {
            if (!targetTouched) {
                target.value = slugify(source.value);
            }
        });
    }

    // Specs key/value repeater.
    const specsContainer = document.querySelector('[data-specs-rows]');
    const specsTemplate = document.querySelector('[data-spec-row-template]');
    const addSpecButton = document.querySelector('[data-add-spec-row]');

    if (specsContainer && specsTemplate && addSpecButton) {
        addSpecButton.addEventListener('click', () => {
            const row = specsTemplate.content.firstElementChild.cloneNode(true);
            specsContainer.appendChild(row);
        });

        specsContainer.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-row]');
            if (!button) return;
            button.closest('[data-spec-row]')?.remove();
        });
    }

    // Product documents repeater.
    const documentsContainer = document.querySelector('[data-documents-rows]');
    const documentsTemplate = document.querySelector('[data-document-row-template]');
    const addDocumentButton = document.querySelector('[data-add-document-row]');

    if (documentsContainer && documentsTemplate && addDocumentButton) {
        addDocumentButton.addEventListener('click', () => {
            const index = documentsContainer.dataset.nextIndex;
            documentsContainer.dataset.nextIndex = Number(index) + 1;

            const html = documentsTemplate.innerHTML.replaceAll('__INDEX__', index);
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            documentsContainer.appendChild(wrapper.firstElementChild);
        });

        documentsContainer.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-document]');
            if (!button) return;

            const row = button.closest('[data-document-row]');
            if (!row) return;

            const idField = row.querySelector('input[name*="[id]"]');
            const isExisting = idField && idField.value !== '';

            if (isExisting) {
                row.querySelector('[data-remove-flag]').value = '1';
                row.classList.add('hidden');
            } else {
                row.remove();
            }
        });
    }
});
