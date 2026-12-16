import { initFormValidation } from './form-validation';

function slugify(value) {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/(^-|-$)/g, '');
}

/**
 * Product specifications editor: quick-start templates, add / remove / reorder rows.
 */
function initSpecs(root) {
    if (!root) return;

    const rows = root.querySelector('[data-specs-rows]');
    const template = root.querySelector('[data-spec-row-template]');
    const empty = root.querySelector('[data-spec-empty]');
    const head = root.querySelector('[data-spec-head]');
    const count = root.querySelector('[data-spec-count]');
    const clearBtn = root.querySelector('[data-clear-specs]');
    const templates = JSON.parse(root.dataset.templates || '{}');

    const allRows = () => [...rows.querySelectorAll('[data-spec-row]')];
    const keyOf = (row) => row.querySelector('input[name="specs_keys[]"]').value.trim();
    const isBlank = (row) => [...row.querySelectorAll('input')].every((i) => i.value.trim() === '');

    const refresh = () => {
        const list = allRows();
        const filled = list.filter((r) => keyOf(r) !== '').length;
        count.textContent = filled;
        // Give each row's inputs and buttons a numbered, paired accessible name.
        list.forEach((row, i) => {
            const [keyInput, valueInput] = row.querySelectorAll('input');
            keyInput?.setAttribute('aria-label', `Specification ${i + 1} name`);
            valueInput?.setAttribute('aria-label', `Specification ${i + 1} value`);
            row.querySelector('[data-remove-row]')?.setAttribute('aria-label', `Remove specification ${i + 1}`);
        });
        empty.hidden = list.length > 0;
        head.hidden = list.length === 0;
        clearBtn.hidden = list.length === 0;
    };

    const addRow = (key = '', value = '', hint = '', focus = true) => {
        const row = template.content.firstElementChild.cloneNode(true);
        const [keyInput, valueInput] = row.querySelectorAll('input');
        keyInput.value = key;
        valueInput.value = value;
        if (hint) valueInput.placeholder = `e.g. ${hint}`;
        rows.appendChild(row);
        if (focus) (key ? valueInput : keyInput).focus();
        refresh();
        return row;
    };

    const flash = (row) => {
        row.classList.add('is-added');
        setTimeout(() => row.classList.remove('is-added'), 1400);
    };

    root.querySelector('[data-add-spec-row]').addEventListener('click', () => flash(addRow()));

    // Quick-start templates: add every spec name not already present (case-insensitive).
    root.querySelectorAll('[data-spec-template]').forEach((btn) => btn.addEventListener('click', () => {
        const preset = templates[btn.dataset.specTemplate];
        if (!preset) return;

        allRows().filter(isBlank).forEach((r) => r.remove());
        const existing = new Set(allRows().map((r) => keyOf(r).toLowerCase()));
        const added = Object.entries(preset.specs)
            .filter(([name]) => !existing.has(name.toLowerCase()))
            .map(([name, example]) => addRow(name, '', example, false));

        added.forEach(flash);
        added[0]?.querySelectorAll('input')[1].focus();
        refresh();

        const note = added.length
            ? `Added ${added.length} ${preset.label.toLowerCase()} spec${added.length === 1 ? '' : 's'}. Fill in the values and remove any you don't need.`
            : `All ${preset.label.toLowerCase()} specs are already in the list.`;
        window.Swal
            ? Swal.fire({ toast: true, position: 'top-end', timer: 3000, showConfirmButton: false, icon: added.length ? 'success' : 'info', title: note })
            : null;
    }));

    rows.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-row]');
        if (!button) return;
        const row = button.closest('[data-spec-row]');
        row.classList.add('is-removing');
        setTimeout(() => { row.remove(); refresh(); }, 160);
    });

    rows.addEventListener('input', refresh);

    // Enter in a value field adds the next row instead of submitting the whole form.
    rows.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.target.tagName !== 'INPUT') return;
        event.preventDefault();
        const row = event.target.closest('[data-spec-row]');
        const isValue = event.target.name === 'specs_values[]';
        if (!isValue) { row.querySelectorAll('input')[1].focus(); return; }
        const next = row.nextElementSibling;
        next ? next.querySelector('input').focus() : flash(addRow());
    });

    clearBtn.addEventListener('click', async () => {
        if (window.Swal) {
            const r = await Swal.fire({ icon: 'warning', title: 'Remove all specifications?', text: 'They are only deleted when you save the product.',
                showCancelButton: true, confirmButtonText: 'Yes, clear all', confirmButtonColor: '#dc2626', reverseButtons: true });
            if (!r.isConfirmed) return;
        } else if (!confirm('Remove all specifications?')) return;
        rows.innerHTML = '';
        refresh();
    });

    // Drag-and-drop reordering, started from the handle only.
    let dragging = null;
    rows.addEventListener('mousedown', (e) => {
        const row = e.target.closest('[data-spec-row]');
        if (row) row.draggable = !!e.target.closest('[data-drag-handle]');
    });
    rows.addEventListener('dragstart', (e) => {
        dragging = e.target.closest('[data-spec-row]');
        dragging?.classList.add('is-dragging');
        e.dataTransfer.effectAllowed = 'move';
    });
    rows.addEventListener('dragover', (e) => {
        if (!dragging) return;
        e.preventDefault();
        const after = allRows().filter((r) => r !== dragging)
            .find((r) => { const box = r.getBoundingClientRect(); return e.clientY < box.top + box.height / 2; });
        rows.insertBefore(dragging, after || null);
    });
    rows.addEventListener('dragend', () => {
        dragging?.classList.remove('is-dragging');
        if (dragging) dragging.draggable = false;
        dragging = null;
    });

    refresh();
}

/** Live previews for the product cover and gallery file inputs. */
function initImagePreviews() {
    const cover = document.querySelector('[data-cover-input]');
    const coverBox = document.querySelector('[data-cover-preview]');
    cover?.addEventListener('change', () => {
        const file = cover.files[0];
        if (!file) return;
        coverBox.innerHTML = '';
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        coverBox.appendChild(img);
    });

    const gallery = document.querySelector('[data-gallery-input]');
    const galleryBox = document.querySelector('[data-gallery-preview]');
    gallery?.addEventListener('change', () => {
        galleryBox.innerHTML = '';
        [...gallery.files].forEach((file) => {
            const item = document.createElement('div');
            item.className = 'gallery-item is-new';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            const tag = document.createElement('span');
            tag.textContent = 'New';
            item.append(img, tag);
            galleryBox.appendChild(item);
        });
    });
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

    initSpecs(document.querySelector('[data-specs]'));
    initImagePreviews();
    initFormValidation();
    initTableScrollHints();
    initRowLinks();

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

/**
 * When a table is wider than its card (phones), show "Swipe to see more columns" above it.
 * The hint hides once the user reaches the end of the row.
 */
function initTableScrollHints() {
    document.querySelectorAll('.table-wrap').forEach((wrap) => {
        const hint = document.createElement('p');
        hint.className = 'table-hint';
        hint.innerHTML = '<i class="fas fa-arrows-left-right" aria-hidden="true"></i> Swipe sideways to see more columns';
        hint.hidden = true;
        wrap.before(hint);

        const update = () => {
            const overflow = wrap.scrollWidth - wrap.clientWidth > 4;
            const atEnd = wrap.scrollLeft + wrap.clientWidth >= wrap.scrollWidth - 4;
            hint.hidden = !overflow || atEnd;
        };
        wrap.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });
}

// Generic modals: <button data-modal-open="id"> opens <div class="modal" id="id" hidden>; [data-modal-close] closes.
document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) {
        const modal = document.getElementById(opener.dataset.modalOpen);
        if (modal) {
            e.preventDefault();
            modal.hidden = false;
            modal.querySelector('input:not([type=hidden]), select, textarea')?.focus();
        }
        return;
    }
    if (e.target.closest('[data-modal-close]')) {
        e.target.closest('.modal').hidden = true;
    }
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('.modal:not([hidden])').forEach((m) => { m.hidden = true; });
});

/**
 * Table rows with data-href open that page when clicked anywhere on the row.
 * Links, buttons and form fields inside the row keep their own action; Ctrl/Cmd-click or
 * middle-click opens the page in a new tab; Enter opens it from the keyboard.
 */
function initRowLinks() {
    const interactive = 'a, button, input, select, textarea, label, summary, [role="button"]';
    document.querySelectorAll('tr[data-href]').forEach((row) => {
        row.tabIndex = 0;
        const open = (newTab) => (newTab ? window.open(row.dataset.href, '_blank', 'noopener') : (window.location.href = row.dataset.href));
        row.addEventListener('click', (e) => {
            if (e.target.closest(interactive) || window.getSelection()?.toString()) return;
            open(e.ctrlKey || e.metaKey);
        });
        row.addEventListener('auxclick', (e) => {
            if (e.button === 1 && !e.target.closest(interactive)) { e.preventDefault(); open(true); }
        });
        row.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target === row) open(e.ctrlKey || e.metaKey);
        });
    });
}
