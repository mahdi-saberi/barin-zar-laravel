(() => {
    const meta = document.querySelector('meta[name="barin-analytics"]');
    if (!meta || navigator.doNotTrack === '1' || navigator.globalPrivacyControl === true) return;
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const product = document.querySelector('.purchase-panel[data-quote-slug]')?.dataset.quoteSlug;
    function send(event) {
        fetch(meta.content, {
            method: 'POST', credentials: 'same-origin', keepalive: true,
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token},
            body: JSON.stringify({event, product: product || null})
        }).catch(() => {});
    }
    document.addEventListener('toggle', e => {
        if (!e.target.open || !product) return;
        if (e.target.matches('[data-clear-price]')) send('price_details_open');
        if (e.target.matches('[data-fit-category]') || e.target.querySelector(':scope > [data-fit-category]')) send('size_guide_open');
    }, true);
    document.addEventListener('click', e => {
        if (e.target.closest('[data-gallery]') && product) send('product_image_view');
        if (e.target.closest('a[href^="tel:"]')) send('contact_click');
    });
})();
