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
