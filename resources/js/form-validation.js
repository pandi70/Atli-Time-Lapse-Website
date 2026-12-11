/**
 * Client-side validation for every <form data-validate>.
 *
 * Uses the browser's built-in constraint checks (required, minlength, maxlength, pattern,
 * type=email/url/number/date, min/max) and shows a friendly message under each field:
 *  - checked when a field loses focus, then live while the user fixes it
 *  - on submit: every field is checked, the first invalid one is focused, and the
 *    submit button is disabled after a valid submit to stop double sending
 *
 * Optional per-field attributes:
 *  data-msg-pattern / data-msg-type / data-msg-range  custom messages
 *  data-digits="10-15"   number of digits a phone number must have
 *  data-match="password" must equal the field with that name (confirm password)
 *  data-counter          show "used / max" characters under a textarea
 *  data-max-size="5120"  max file size in KB for file inputs
 *
 * The server validates everything again; this only gives faster feedback.
 */

const INVALID = ['border-red-400', 'is-invalid'];

function fieldLabel(field) {
    const label = field.id && field.form?.querySelector(`label[for="${CSS.escape(field.id)}"]`);
    const text = (label?.textContent || field.getAttribute('aria-label') || field.placeholder || 'This field')
        .replace(/\*|\(optional\)/gi, '')
        .trim();
    return text || 'This field';
}

function customCheck(field) {
    const value = field.value.trim();

    if (field.dataset.digits && value) {
        const [min, max] = field.dataset.digits.split('-').map(Number);
        const digits = value.replace(/\D/g, '').length;
        if (digits < min || digits > max) {
            return field.dataset.msgPattern || `Enter ${min} to ${max} digits.`;
        }
    }

    if (field.dataset.match) {
        const other = field.form.querySelector(`[name="${CSS.escape(field.dataset.match)}"]`);
        if (other && value !== other.value.trim()) {
            return field.dataset.msgMatch || 'The two values do not match.';
        }
    }

    if (field.type === 'file' && field.dataset.maxSize && field.files?.length) {
        const maxKb = Number(field.dataset.maxSize);
        const tooBig = [...field.files].find((file) => file.size / 1024 > maxKb);
        if (tooBig) {
            return `"${tooBig.name}" is larger than ${maxKb >= 1024 ? `${maxKb / 1024} MB` : `${maxKb} KB`}.`;
        }
    }

    // Spaces-only values pass "required" in the browser; treat them as empty.
    if (field.required && field.type !== 'file' && field.tagName !== 'SELECT' && field.value.length && !value) {
        return `${fieldLabel(field)} is required.`;
    }

    return '';
}

function messageFor(field) {
    const v = field.validity;
    const label = fieldLabel(field);

    if (v.valueMissing && field.dataset.msgRequired) return field.dataset.msgRequired;
    if (v.valueMissing) {
        return field.tagName === 'SELECT' ? `Please select ${label.toLowerCase()}.` : `${label} is required.`;
    }
    if (v.typeMismatch) {
        if (field.dataset.msgType) return field.dataset.msgType;
        if (field.type === 'email') return 'Enter a valid email address, e.g. name@company.com.';
        if (field.type === 'url') return 'Enter a full web address starting with http:// or https://.';
        return `${label} is not in the right format.`;
    }
    if (v.tooShort) return `${label} must be at least ${field.minLength} characters (now ${field.value.length}).`;
    if (v.tooLong) return `${label} may not be longer than ${field.maxLength} characters.`;
    if (v.patternMismatch) return field.dataset.msgPattern || `${label} is not in the right format.`;
    if (v.rangeUnderflow || v.rangeOverflow) {
        if (field.dataset.msgRange) return field.dataset.msgRange;
        if (v.rangeUnderflow) return `${label} must be at least ${field.min}.`;
        return `${label} may not be more than ${field.max}.`;
    }
    if (v.stepMismatch) return `${label} must be a whole number.`;
    if (v.badInput) return `${label} is not a valid value.`;
    if (v.customError) return field.validationMessage;
    return field.validationMessage || `${label} is invalid.`;
}

function errorElement(field) {
    const id = `${field.name.replace(/\W+/g, '_')}-error`;
    let el = field.form.querySelector(`#${CSS.escape(field.id ? `${field.id}-error` : id)}`)
        || field.form.querySelector(`#${CSS.escape(id)}`);

    if (!el) {
        el = document.createElement('p');
        el.id = field.id ? `${field.id}-error` : id;
        el.className = 'field-error mt-1 text-sm text-red-600';
        el.hidden = true;
        // Place it after the field's wrapper when the field sits inside a decorated box (e.g. a select with an icon).
        const anchor = field.parentElement?.classList.contains('relative') ? field.parentElement : field;
        anchor.insertAdjacentElement('afterend', el);
    }
    field.setAttribute('aria-describedby', el.id);
    return el;
}

function validateField(field) {
    if (field.disabled || field.type === 'hidden' || field.name === 'hp_website' || !field.willValidate) {
        return true;
    }

    field.setCustomValidity('');
    const custom = customCheck(field);
    if (custom) field.setCustomValidity(custom);

    const valid = field.checkValidity();
    const el = errorElement(field);

    el.textContent = valid ? '' : messageFor(field);
    el.hidden = valid;
    field.classList.toggle(INVALID[0], !valid);
    field.classList.toggle(INVALID[1], !valid);
    field.toggleAttribute('aria-invalid', !valid);
    if (!valid) field.setAttribute('aria-invalid', 'true');

    return valid;
}

function attachCounter(field) {
    if (!field.maxLength || field.maxLength < 1) return;
    const counter = document.createElement('p');
    counter.className = 'char-counter mt-1 text-right text-xs text-stone-400';
    const update = () => {
        counter.textContent = `${field.value.length} / ${field.maxLength}`;
        counter.classList.toggle('text-red-500', field.value.length > field.maxLength * 0.95);
    };
    field.insertAdjacentElement('afterend', counter);
    field.addEventListener('input', update);
    update();
}

/**
 * Emails, phone numbers and URLs look "wrong" until they're finished, so their
 * format is only checked when the user leaves the field.
 */
function deferPattern(field) {
    return ['email', 'url', 'tel'].includes(field.type) || field.hasAttribute('data-digits');
}

/** Amber "limit reached" note under a field that has hit its maxlength. */
function showLimit(field, on, trimmed = false) {
    const id = `${field.id || field.name.replace(/\W+/g, '_')}-limit`;
    let note = document.getElementById(id);

    if (!on) {
        note?.remove();
        return;
    }
    if (!note) {
        note = document.createElement('p');
        note.id = id;
        note.className = 'field-limit mt-1 text-xs font-medium text-amber-600';
        note.setAttribute('role', 'status');
        const error = document.getElementById(field.getAttribute('aria-describedby') || '');
        const anchor = error && error.previousElementSibling === field ? error
            : (field.parentElement?.classList.contains('relative') ? field.parentElement : field);
        anchor.insertAdjacentElement('afterend', note);
    }
    note.textContent = trimmed
        ? `Pasted text was cut to the maximum of ${field.maxLength} characters.`
        : `Maximum ${field.maxLength} characters reached. ${fieldLabel(field)} can't be longer.`;
}

/** Adds a red * to the label of every required field that doesn't show one yet. */
function markRequired(field) {
    if (!field.required || !field.id || field.type === 'hidden') return;
    const label = field.form?.querySelector(`label[for="${CSS.escape(field.id)}"]`);
    if (!label || label.classList.contains('sr-only') || label.textContent.includes('*')) return;
    const star = document.createElement('span');
    star.className = 'required-star text-red-500';
    star.setAttribute('aria-hidden', 'true');
    star.textContent = ' *';
    label.appendChild(star);
}

export function initFormValidation(root = document) {
    root.querySelectorAll('form[data-validate]').forEach((form) => {
        if (form.dataset.validateReady) return;
        form.dataset.validateReady = '1';
        form.noValidate = true;

        const fields = () => [...form.elements].filter((el) => ['INPUT', 'SELECT', 'TEXTAREA'].includes(el.tagName));

        fields().forEach((field) => {
            if (field.hasAttribute('data-counter')) attachCounter(field);
            markRequired(field);

            // Server-side errors are already on the page: mark those fields as touched.
            if (field.getAttribute('aria-invalid') === 'true') field.dataset.touched = '1';

            field.addEventListener('blur', () => {
                if (field.value !== '' || field.required) {
                    field.dataset.touched = '1';
                    validateField(field);
                }
            });

            // The browser silently stops typing at maxlength: say why.
            const isText = ['text', 'email', 'tel', 'url', 'search', 'password', 'textarea'].includes(field.type);
            if (isText && field.maxLength > 0) {
                field.addEventListener('keydown', (event) => {
                    const typing = event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey;
                    const noSelection = field.selectionStart === field.selectionEnd;
                    if (typing && noSelection && field.value.length >= field.maxLength) showLimit(field, true);
                });
                field.addEventListener('paste', (event) => {
                    const pasted = event.clipboardData?.getData('text') ?? '';
                    const room = field.maxLength - field.value.length + (field.selectionEnd - field.selectionStart);
                    if (pasted.length > room) setTimeout(() => showLimit(field, true, true), 0);
                });
                field.addEventListener('input', () => {
                    if (field.value.length < field.maxLength) showLimit(field, false);
                    else showLimit(field, true);
                });
                field.addEventListener('blur', () => showLimit(field, false));
            }

            const live = () => {
                if (field.dataset.touched) {
                    validateField(field);
                } else if (field.value !== '' && field.validity.patternMismatch && !deferPattern(field)) {
                    // Not-allowed characters (e.g. digits in a name) are flagged while typing.
                    field.dataset.touched = '1';
                    validateField(field);
                }
                // Re-check a "confirm" field when the field it matches changes.
                form.querySelectorAll(`[data-match="${CSS.escape(field.name)}"]`).forEach((other) => {
                    if (other.dataset.touched) validateField(other);
                });
            };
            field.addEventListener('input', live);
            field.addEventListener('change', live);
        });

        form.addEventListener('submit', (event) => {
            let firstInvalid = null;
            fields().forEach((field) => {
                field.dataset.touched = '1';
                if (!validateField(field) && !firstInvalid) firstInvalid = field;
            });

            if (firstInvalid) {
                event.preventDefault();
                event.stopImmediatePropagation();
                firstInvalid.focus({ preventScroll: true });
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            // Trim text values before sending.
            fields().forEach((field) => {
                if (['text', 'email', 'tel', 'url', 'search'].includes(field.type) || field.tagName === 'TEXTAREA') {
                    field.value = field.value.trim();
                }
            });

            // Stop double submits. Deferred so the clicked button's name/value is still sent,
            // and skipped if another handler (e.g. a confirm dialog) cancelled the submit.
            setTimeout(() => {
                if (event.defaultPrevented) return;
                form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
                    button.disabled = true;
                    button.classList.add('opacity-60', 'cursor-wait');
                });
            }, 0);
        });
    });
}

// Fields with data-normalize-url: add https:// to a bare domain when the user leaves the field.
document.addEventListener('focusout', (event) => {
    const field = event.target;
    if (!field.matches?.('[data-normalize-url]')) return;
    const value = field.value.trim();
    if (value && !/^https?:\/\//i.test(value) && /^[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}(\/\S*)?$/.test(value)) {
        field.value = `https://${value}`;
        field.dispatchEvent(new Event('input', { bubbles: true }));
    }
}, true);
