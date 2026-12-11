import { initFormValidation } from './form-validation';

initFormValidation();

document.addEventListener('click', (event) => {
    const thumb = event.target.closest('[data-gallery-thumb]');
    if (!thumb) return;

    const gallery = thumb.closest('[data-product-gallery]');
    const main = gallery?.querySelector('[data-gallery-main]');
    if (!main) return;

    main.src = thumb.dataset.src;

    gallery.querySelectorAll('[data-gallery-thumb]').forEach((btn) => {
        btn.classList.toggle('ring-2', btn === thumb);
        btn.classList.toggle('ring-stone-900', btn === thumb);
        btn.classList.toggle('ring-stone-200', btn !== thumb);
    });
});

/**
 * Scroll spy for side menus (<nav data-scrollspy> with links [data-spy-link="sectionId"]):
 * highlights the section currently on screen.
 */
document.querySelectorAll('[data-scrollspy]').forEach((nav) => {
    const links = [...nav.querySelectorAll('[data-spy-link]')];
    const sections = links.map((link) => document.getElementById(link.dataset.spyLink)).filter(Boolean);
    if (!sections.length) return;

    const ACTIVE = ['lg:!border-brand-400', 'lg:bg-brand-50', '!text-stone-900', 'font-semibold', '!border-brand-400', 'bg-brand-50'];
    const setActive = (id) => {
        links.forEach((link) => {
            const on = link.dataset.spyLink === id;
            ACTIVE.forEach((cls) => link.classList.toggle(cls, on));
            link.querySelector('svg')?.classList.toggle('!text-brand-700', on);
            if (on) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
    };

    const update = () => {
        // The last section whose top has passed ~35% of the viewport is the current one.
        const line = window.innerHeight * 0.35;
        let current = sections[0].id;
        sections.forEach((section) => {
            if (section.getBoundingClientRect().top <= line) current = section.id;
        });
        // At the very bottom of the page, select the last section.
        if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
            current = sections[sections.length - 1].id;
        }
        setActive(current);
    };

    let ticking = false;
    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => { update(); ticking = false; });
    }, { passive: true });
    update();
});

/**
 * Success popup ([data-toast]): slides in, closes itself after data-toast-duration ms,
 * pauses while the pointer is over it, and has a close button.
 */
document.querySelectorAll('[data-toast]').forEach((toast) => {
    const duration = Number(toast.dataset.toastDuration) || 4000;
    const bar = toast.querySelector('[data-toast-bar]');
    let remaining = duration;
    let startedAt = 0;
    let timer = null;
    let closed = false;

    const close = () => {
        if (closed) return;
        closed = true;
        clearTimeout(timer);
        toast.classList.add('toast-hide');
        toast.addEventListener('animationend', () => toast.remove(), { once: true });
        setTimeout(() => toast.remove(), 400); // fallback if animations are off
    };

    const run = () => {
        startedAt = Date.now();
        timer = setTimeout(close, remaining);
        if (bar) {
            bar.style.transition = `width ${remaining}ms linear`;
            bar.style.width = '0%';
        }
    };

    const pause = () => {
        clearTimeout(timer);
        remaining -= Date.now() - startedAt;
        if (bar) {
            bar.style.width = `${(remaining / duration) * 100}%`;
            bar.style.transition = 'none';
        }
    };

    if (bar) bar.style.width = '100%';
    toast.querySelector('[data-toast-close]')?.addEventListener('click', close);
    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('mouseleave', () => { if (!closed) run(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

    requestAnimationFrame(() => requestAnimationFrame(run));
});

/**
 * Header menus built with <details> (mobile menu): Escape closes the open menu and
 * returns focus to its button; clicking outside closes it too.
 */
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('header details[open]').forEach((menu) => {
        menu.removeAttribute('open');
        menu.querySelector('summary')?.focus();
    });
});
document.addEventListener('click', (event) => {
    document.querySelectorAll('header details[open]').forEach((menu) => {
        if (!menu.contains(event.target)) menu.removeAttribute('open');
    });
});
document.querySelectorAll('header details').forEach((menu) => {
    const summary = menu.querySelector('summary');
    const sync = () => summary?.setAttribute('aria-expanded', menu.open ? 'true' : 'false');
    menu.addEventListener('toggle', sync);
    sync();
});

/**
 * Quick-pick chips: <button data-quick-pick="Text" data-target="textareaId">.
 * Tap to add "• Text" as a line in the message, tap again to remove it.
 */
document.querySelectorAll('[data-quick-pick]').forEach((chip) => {
    const text = document.getElementById(chip.dataset.target);
    if (!text) return;
    const line = `• ${chip.dataset.quickPick}`;
    const sync = () => chip.setAttribute('aria-pressed', text.value.split('\n').includes(line) ? 'true' : 'false');
    chip.addEventListener('click', () => {
        const lines = text.value.split('\n');
        text.value = lines.includes(line)
            ? lines.filter((l) => l !== line).join('\n')
            : (text.value.trim() ? `${text.value.replace(/\s+$/, '')}\n` : '') + line;
        text.dispatchEvent(new Event('input', { bubbles: true }));
        text.focus({ preventScroll: true });
    });
    text.addEventListener('input', sync);
    sync();
});

/** <textarea data-autogrow>: grows with its content (up to 360 px) instead of scrolling inside. */
document.querySelectorAll('textarea[data-autogrow]').forEach((text) => {
    const grow = () => { text.style.height = 'auto'; text.style.height = `${Math.min(text.scrollHeight + 2, 360)}px`; };
    text.addEventListener('input', grow);
    grow();
});

/**
 * Progress steps (<x-form-steps form="formId">): tick a step once every required field
 * in the form's matching [data-section] is filled in and valid.
 */
document.querySelectorAll('[data-form-steps]').forEach((list) => {
    const form = document.getElementById(list.dataset.formSteps);
    if (!form) return;
    const update = () => {
        list.querySelectorAll('[data-step]').forEach((step) => {
            const section = form.querySelector(`[data-section="${step.dataset.step}"]`);
            if (!section) return;
            const fields = [...section.querySelectorAll('input, select, textarea')].filter((f) => f.required);
            const done = fields.length > 0 && fields.every((f) => (f.type === 'radio' || f.value.trim() !== '') && f.checkValidity());
            const dot = step.querySelector('.step-dot');
            dot.classList.toggle('border-emerald-500', done);
            dot.classList.toggle('bg-emerald-500', done);
            dot.classList.toggle('text-white', done);
            step.querySelector('.step-num').classList.toggle('hidden', done);
            step.querySelector('.step-check').classList.toggle('hidden', !done);
        });
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
});
