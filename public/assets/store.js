'use strict';

const image = document.querySelector('#product-image');
const galleryVideo = document.querySelector('#product-video');
const thumbnails = document.querySelectorAll('[data-gallery]');
for (const thumbnail of thumbnails) {
    thumbnail.addEventListener('click', () => {
        const showVideo = thumbnail.dataset.type === 'video';
        if (showVideo) {
            if (galleryVideo.getAttribute('src') !== thumbnail.dataset.gallery) galleryVideo.src = thumbnail.dataset.gallery;
            galleryVideo.setAttribute('aria-label', thumbnail.dataset.alt);
        } else {
            galleryVideo.pause();
            image.src = thumbnail.dataset.gallery;
            image.alt = thumbnail.dataset.alt;
        }
        galleryVideo.hidden = !showVideo;
        image.hidden = showVideo;
        for (const button of thumbnails) {
            button.setAttribute('aria-pressed', String(button === thumbnail));
        }
    });
}

for (const alternate of document.querySelectorAll('[data-product-alternate]')) {
    const link = alternate.closest('.product-card-link');
    const loadPhoto = () => {
        if (!alternate.isConnected) return;
        const photo = alternate.content.firstElementChild;
        photo.addEventListener('load', () => photo.classList.add('is-loaded'), { once: true });
        alternate.replaceWith(photo);
    };
    link.addEventListener('pointerenter', event => {
        if (event.pointerType !== 'touch') loadPhoto();
    });
    link.addEventListener('focus', loadPhoto, { once: true });
}

const catalogRail = document.querySelector('[data-catalog-rail]');
const activeFamily = catalogRail?.querySelector('[aria-current="page"]');
if (activeFamily) {
    const rail = catalogRail.getBoundingClientRect();
    const family = activeFamily.getBoundingClientRect();
    if (family.left < rail.left) catalogRail.scrollLeft += family.right - rail.right;
}

const seo = document.querySelector('[data-seo-form]');
if (seo) {
    const update = () => {
        const title = seo.elements.title.value.trim();
        const description = seo.elements.description.value.trim();
        const keyword = seo.elements.keyword.value.trim();
        document.querySelector('#snippet-title').textContent = title || 'عنوان صفحه';
        document.querySelector('#snippet-description').textContent = description || 'توضیح متای صفحه';
        document.querySelector('#seo-checks').textContent = [
            title.length >= 30 && title.length <= 65 ? 'طول عنوان مناسب است' : 'عنوان پیشنهادی ۳۰ تا ۶۵ نویسه',
            description.length >= 70 && description.length <= 160 ? 'طول توضیح مناسب است' : 'توضیح پیشنهادی ۷۰ تا ۱۶۰ نویسه',
            keyword && title.includes(keyword) && description.includes(keyword) ? 'کلیدواژه در عنوان و توضیح وجود دارد' : 'کلیدواژه هدف را در عنوان و توضیح به‌کار ببرید',
        ].join(' · ');
    };
    seo.addEventListener('input', update);
    update();
}

const dimensionForm = document.querySelector('[data-product-dimensions]');
if (dimensionForm) {
    const form = dimensionForm.closest('form');
    const category = form.elements.category;
    const style = form.elements.bracelet_style;
    const styleField = dimensionForm.querySelector('[data-bracelet-style-field]');
    const setHint = dimensionForm.querySelector('[data-set-dimension-hint]');
    const fields = dimensionForm.querySelectorAll('[data-dimension-type]');
    const sync = () => {
        const isSet = category.value === 'set';
        const isBracelet = category.value === 'bracelet';
        styleField.hidden = !isBracelet;
        style.disabled = !isBracelet;
        setHint.hidden = !isSet;
        const type = isBracelet ? style.value : category.value;
        for (const piece of fields) {
            const visible = isSet || piece.dataset.dimensionType === type;
            piece.hidden = !visible;
            piece.disabled = !visible;
            const required = form.hasAttribute('data-new-product') || type === 'bangle';
            for (const field of piece.querySelectorAll('[data-primary-dimension]')) {
                field.required = required && visible && !isSet;
            }
        }
    };
    category.addEventListener('change', sync);
    style.addEventListener('change', sync);
    sync();
}

const collectionNavigation = document.querySelector('[data-collection-tabs]');
if (collectionNavigation) {
    const tabs = Array.from(collectionNavigation.querySelectorAll('[data-collection-tab]'));
    const panels = tabs.map(tab => document.getElementById(tab.hash.slice(1)));
    const controls = document.querySelector('[data-collection-controls]');
    let selectedIndex = 0;
    collectionNavigation.setAttribute('role', 'tablist');

    const select = (index, focus = false) => {
        selectedIndex = index;
        tabs.forEach((tab, current) => {
            const selected = index === current;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[current].hidden = !selected;
        });
        if (focus) tabs[index].focus();
    };

    tabs.forEach((tab, index) => {
        const panel = panels[index];
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panel.id);
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        tab.addEventListener('click', event => {
            event.preventDefault();
            select(index);
        });
        tab.addEventListener('keydown', event => {
            const next = {
                ArrowLeft: (index + 1) % tabs.length,
                ArrowRight: (index + tabs.length - 1) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
                ' ': index,
            }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            select(next, true);
        });
    });
    select(Math.max(0, tabs.findIndex(tab => tab.hash === location.hash)));

    if (controls) {
        const status = controls.querySelector('[role="status"]');
        for (const button of controls.querySelectorAll('[data-collection-step]')) {
            button.addEventListener('click', () => {
                select((selectedIndex + Number(button.dataset.collectionStep) + tabs.length) % tabs.length);
                tabs[selectedIndex].scrollIntoView({ block: 'nearest', inline: 'nearest' });
                status.textContent = tabs[selectedIndex].textContent;
            });
        }
        controls.hidden = false;
    }
}

const categorySlider = document.querySelector('[data-category-slider]');
if (categorySlider) {
    const gallery = categorySlider.querySelector('.category-gallery');
    const controls = categorySlider.querySelector('[data-slider-controls]');
    const previous = categorySlider.querySelector('[data-slider-previous]');
    const next = categorySlider.querySelector('[data-slider-next]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const updateControls = () => {
        const offset = Math.abs(gallery.scrollLeft);
        const maximum = gallery.scrollWidth - gallery.clientWidth;
        controls.hidden = maximum <= 2;
        previous.disabled = offset <= 2;
        next.disabled = offset >= maximum - 2;
    };
    const move = direction => gallery.scrollBy({
        left: direction * gallery.clientWidth,
        behavior: reducedMotion.matches ? 'auto' : 'smooth',
    });

    previous.addEventListener('click', () => move(1));
    next.addEventListener('click', () => move(-1));
    gallery.addEventListener('scroll', updateControls, { passive: true });
    new ResizeObserver(updateControls).observe(gallery);
    updateControls();
}

for (const link of document.querySelectorAll('.product-tool-links a')) {
    const tool = document.getElementById(link.hash.slice(1));
    if (location.hash === link.hash) tool.open = true;
    link.addEventListener('click', () => { tool.open = true; });
}

const rateBar = document.querySelector('[data-rate-url]');
if (rateBar) {
    const minute = 60_000;
    const price = rateBar.querySelector('[data-rate-price]');
    const updated = rateBar.querySelector('[data-rate-time]');
    const source = rateBar.querySelector('[data-rate-source]');
    const reload = rateBar.querySelector('[data-rate-reload]');
    const initialValue = Number(rateBar.dataset.rateValue);
    const panels = Array.from(document.querySelectorAll('[data-quote-slug]'));
    const slugs = new Set(panels.map(panel => panel.dataset.quoteSlug));
    const endpoint = new URL(rateBar.dataset.rateUrl, window.location.href);
    for (const slug of slugs) endpoint.searchParams.append('products[]', slug);
    const numberFormat = new Intl.NumberFormat('fa-IR');
    const persianPrice = new Intl.NumberFormat('fa-IR');
    const formatAmount = value => persianPrice.format(Math.round(value / 10_000) * 10_000);
    const persianPercent = new Intl.NumberFormat('fa-IR', { style: 'percent', maximumFractionDigits: 1 });
    const clearPrice = document.querySelector('[data-clear-price]');
    const refresh = clearPrice?.querySelector('[data-clear-refresh]');
    const feedback = clearPrice?.querySelector('[data-clear-feedback]');
    const segments = Array.from(clearPrice?.querySelectorAll('[data-clear-segment]') ?? []);

    function highlightSegment() {
        const selected = clearPrice.querySelector('[data-clear-part][open]')?.dataset.clearPart;
        const active = segments.find(segment => segment.dataset.clearSegment === selected
            && parseFloat(segment.getAttribute('stroke-dasharray')) > 0);
        for (const segment of segments) segment.classList.toggle('is-muted', Boolean(active && segment !== active));
    }

    let lastCheck = Date.now();
    let timer;
    let checking = false;

    async function refreshRate() {
        if (document.hidden || checking) return false;
        checking = true;
        if (refresh) refresh.disabled = true;
        lastCheck = Date.now();

        try {
            const response = await fetch(endpoint, {
                cache: 'no-store',
                headers: { Accept: 'application/json' },
                signal: AbortSignal.timeout(10_000),
            });
            if (!response.ok) return false;

            const rate = await response.json();
            rateBar.hidden = !rate.value;
            if (!rate.value) return false;

            price.textContent = rate.price;
            updated.textContent = rate.updated ?? '';
            updated.hidden = !rate.datetime;
            if (rate.datetime) updated.dateTime = rate.datetime;
            else updated.removeAttribute('datetime');
            source.textContent = rate.source ?? '';
            source.hidden = !rate.source;
            let updatedClearPrice = false;
            for (const panel of panels) {
                const quote = rate.quotes?.[panel.dataset.quoteSlug];
                if (!Number.isSafeInteger(quote?.total)) continue;
                for (const field of panel.querySelectorAll('[data-quote-field]')) {
                    const formatter = field.closest('[data-clear-price]') ? persianPrice : numberFormat;
                    field.textContent = formatAmount(quote[field.dataset.quoteField]);
                }
                if (clearPrice && panel.contains(clearPrice)) {
                    const time = clearPrice.querySelector('[data-clear-time]');
                    const origin = clearPrice.querySelector('[data-clear-source]');
                    time.textContent = rate.updated ?? '';
                    time.hidden = !rate.datetime;
                    if (rate.datetime) time.dateTime = rate.datetime;
                    else time.removeAttribute('datetime');
                    origin.textContent = rate.source ?? '';
                    origin.hidden = !rate.source;
                    const gross = quote.total + quote.discount;
                    clearPrice.querySelector('[data-clear-gross]').textContent = formatAmount(gross);
                    let offset = 0;
                    for (const segment of segments) {
                        const share = gross > 0 ? quote[segment.dataset.clearSegment] / gross * 100 : 0;
                        segment.setAttribute('stroke-dasharray', `${share} 100`);
                        segment.setAttribute('stroke-dashoffset', String(-offset));
                        offset += share;
                    }
                    highlightSegment();
                    for (const share of clearPrice.querySelectorAll('[data-clear-share]')) {
                        share.textContent = persianPercent.format(gross > 0 ? quote[share.dataset.clearShare] / gross : 0);
                    }
                    clearPrice.querySelector('[data-clear-minus]').hidden = quote.discount === 0;
                    updatedClearPrice = true;
                }
                for (const element of panel.querySelectorAll('[data-quote-price]')) element.hidden = false;
                for (const element of panel.querySelectorAll('[data-quote-missing]')) element.hidden = true;
            }
            if (reload) reload.hidden = rate.value === initialValue || (slugs.size > 0 && Object.keys(rate.quotes ?? {}).length === slugs.size);
            return updatedClearPrice;
        } catch {
            return false;
        } finally {
            checking = false;
            if (refresh) refresh.disabled = false;
            scheduleCheck();
        }
    }

    function scheduleCheck() {
        window.clearTimeout(timer);
        if (document.hidden || checking) return;
        timer = window.setTimeout(refreshRate, Math.max(0, minute - (Date.now() - lastCheck)));
    }

    if (refresh) {
        refresh.hidden = false;
        refresh.addEventListener('click', async () => {
            feedback.hidden = false;
            feedback.textContent = 'در حال بررسی نرخ…';
            feedback.textContent = await refreshRate()
                ? 'آخرین نرخ ثبت‌شده دریافت شد.'
                : 'به‌روزرسانی انجام نشد. دوباره تلاش کنید.';
        });
        for (const part of clearPrice.querySelectorAll('[data-clear-part]')) {
            part.addEventListener('toggle', highlightSegment);
        }
    }

    document.addEventListener('visibilitychange', scheduleCheck);
    window.addEventListener('pageshow', scheduleCheck);
    scheduleCheck();
}

const checkoutForm = document.querySelector('[data-checkout-form]');
if (checkoutForm) {
    const updateAddress = () => {
        const shipping = checkoutForm.elements.delivery.value === 'shipping';
        checkoutForm.querySelector('[data-shipping-address]').hidden = !shipping;
        checkoutForm.querySelector('[data-pickup-note]').hidden = shipping;
        checkoutForm.elements.address.required = shipping;
    };
    checkoutForm.elements.delivery.addEventListener('change', updateAddress);
    updateAddress();
}

// Measurements stay in the current page and are never submitted.
const formatFit = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 1 });
function readFitMeasurement(value) {
    const raw = value.trim()
        .replace(/[۰-۹]/g, digit => String(digit.charCodeAt(0) - 1776))
        .replace(/[٠-٩]/g, digit => String(digit.charCodeAt(0) - 1632))
        .replace(/[٫,]/g, '.');
    return /^\d+(?:\.\d+)?$/.test(raw) ? Number(raw) : NaN;
}

function compareFit(productSize, target, unit, extension = 0) {
    if (!productSize) return '';
    const shown = formatFit.format(productSize);
    const difference = Math.round((productSize - target) * 10) / 10;
    if (extension && target >= productSize && target <= productSize + extension) {
        return `اندازهٔ انتخابی در بازهٔ تنظیم این محصول است (${shown} تا ${formatFit.format(productSize + extension)} ${unit}).`;
    }
    if (!difference) return `اندازهٔ ثبت‌شدهٔ محصول هم ${shown} ${unit} است.`;
    const direction = difference > 0 ? 'بیشتر' : 'کمتر';
    return `اندازهٔ محصول ${shown} ${unit} است، حدود ${formatFit.format(Math.abs(difference))} ${unit} ${direction} از اندازهٔ انتخابی.`;
}

for (const card of document.querySelectorAll('[data-visual-fit]')) {
    const controls = card.querySelector('[data-visual-controls]');
    const method = card.querySelector('[data-visual-method]');
    const range = card.querySelector('[data-visual-range]');
    const input = card.querySelector('[data-visual-precise]');
    const diagramValue = card.querySelector('[data-visual-diameter]');
    const results = card.querySelector('[data-visual-results]');
    const primary = card.querySelector('[data-visual-primary]');
    const secondary = card.querySelector('[data-visual-secondary]');
    const error = card.querySelector('[data-visual-error]');
    const sample = card.querySelector('[data-visual-sample]');
    const comparison = card.querySelector('[data-visual-compare]');
    const isRing = card.dataset.visualFit === 'ring';
    const productSize = Number(card.dataset.visualProductSize);
    let activeMethod = method.value;
    let isSample = true;

    function update(value) {
        const min = Number(range.min);
        const max = Number(range.max);
        const valid = value >= min && value <= max;
        results.hidden = !valid;
        diagramValue.hidden = !valid;
        error.hidden = valid;
        sample.hidden = !isSample;
        comparison.hidden = true;

        if (!valid) {
            input.setAttribute('aria-invalid', 'true');
            error.textContent = `اندازه‌ای بین ${formatFit.format(min)} تا ${formatFit.format(max)} میلی‌متر وارد کنید.`;
            return;
        }

        input.removeAttribute('aria-invalid');
        const diameter = activeMethod === 'circumference' ? value / Math.PI : value;
        const diameterLabel = `${formatFit.format(diameter)} میلی‌متر`;
        const circumference = diameter * Math.PI;
        diagramValue.textContent = diameterLabel;
        primary.textContent = isRing ? formatFit.format(Math.round(circumference)) : diameterLabel;
        secondary.textContent = isRing ? diameterLabel : `${formatFit.format(circumference / 10)} سانتی‌متر`;
        comparison.textContent = isSample ? '' : compareFit(productSize, diameter, 'میلی‌متر');
        comparison.hidden = !comparison.textContent;
    }

    function syncRange() {
        const position = (range.valueAsNumber - Number(range.min)) / (Number(range.max) - Number(range.min)) * 100;
        range.style.setProperty('--fit-position', `${position}%`);
        range.setAttribute('aria-valuetext', `${formatFit.format(range.valueAsNumber)} میلی‌متر`);
    }

    function syncFromRange() {
        input.value = formatFit.format(range.valueAsNumber);
        syncRange();
        update(range.valueAsNumber);
    }

    range.addEventListener('input', () => {
        isSample = false;
        syncFromRange();
    });
    input.addEventListener('input', () => {
        isSample = false;
        const value = readFitMeasurement(input.value);
        if (value >= Number(range.min) && value <= Number(range.max)) {
            range.value = value;
            syncRange();
        }
        update(value);
    });
    method.addEventListener('change', () => {
        const previous = readFitMeasurement(input.value);
        const value = previous >= Number(range.min) && previous <= Number(range.max) ? previous : range.valueAsNumber;
        const converted = activeMethod === 'circumference' ? value / Math.PI : value * Math.PI;
        const option = method.selectedOptions[0];
        activeMethod = method.value;
        range.min = option.dataset.min;
        range.max = option.dataset.max;
        range.value = converted.toFixed(1);
        card.querySelector('[data-visual-range-label]').textContent = option.textContent;
        card.querySelector('[data-visual-input-label]').textContent = `${option.textContent} (میلی‌متر)`;
        syncFromRange();
    });

    controls.hidden = false;
    syncFromRange();
}

for (const piece of document.querySelectorAll('[data-fit-piece]')) {
    const result = piece.querySelector('[data-fit-result]');
    const label = result.querySelector('[data-fit-result-label]');
    const value = result.querySelector('[data-fit-result-value]');
    const detail = result.querySelector('[data-fit-result-detail]');
    const methods = piece.querySelectorAll('[data-fit-method]');
    const neckPreview = piece.querySelector('[data-fit-neck-preview]');
    const productSize = Number(piece.dataset.fitProductSize);
    const extension = Number(piece.dataset.fitExtension);

    function showResult(title, measurement = '', note = '') {
        label.textContent = title;
        value.textContent = measurement;
        detail.textContent = note;
        detail.hidden = !note;
    }

    for (const method of methods) {
        const input = method.querySelector('[data-fit-measure]');
        const style = method.querySelector('[data-fit-style]');
        const min = Number(method.dataset.fitMin);
        const max = Number(method.dataset.fitMax);

        function update() {
            if (neckPreview) {
                for (const line of neckPreview.querySelectorAll('[data-fit-neck-position]')) {
                    line.classList.toggle('is-selected', line.dataset.fitNeckPosition === style.value);
                }
                neckPreview.querySelector('[data-fit-neck-caption]').textContent = ` · ${style.selectedOptions[0].textContent}`;
            }
            if (!input.value.trim()) {
                input.removeAttribute('aria-invalid');
                showResult(piece.dataset.fitPiece === 'earrings' ? 'طول دلخواه را وارد کنید.' : 'اندازهٔ خود را وارد کنید.');
                return;
            }

            const length = readFitMeasurement(input.value);
            const valid = length >= min && length <= max;
            if (!valid) {
                input.setAttribute('aria-invalid', 'true');
                showResult(`عددی بین ${formatFit.format(min)} و ${formatFit.format(max)} وارد کنید.`);
                return;
            }

            input.removeAttribute('aria-invalid');
            if (piece.dataset.fitPiece === 'earrings') {
                const drop = length <= 15 ? 'آویز کوتاه' : length <= 35 ? 'آویز متوسط' : 'آویز بلند';
                showResult('طول آویز دلخواه شما', `${formatFit.format(length)} میلی‌متر`, [drop, compareFit(productSize, length, 'میلی‌متر')].filter(Boolean).join(' · '));
            } else {
                const suggested = length + Number(style.value);
                showResult('طول پیشنهادی تقریبی با قفل', `${formatFit.format(suggested)} سانتی‌متر`, compareFit(productSize, suggested, 'سانتی‌متر', extension) || style.selectedOptions[0].textContent);
            }
        }

        input.addEventListener('input', update);
        style?.addEventListener('change', update);
        method.querySelector('[data-fit-controls]').hidden = false;

        update();
    }

    result.hidden = false;
}

const themeToggle = document.querySelector('[data-theme-toggle]');
if (themeToggle) {
    const root = document.documentElement;
    const sync = () => themeToggle.setAttribute('aria-pressed', String(root.dataset.storeTheme === 'dark'));
    sync();
    themeToggle.addEventListener('click', () => {
        root.dataset.storeTheme = root.dataset.storeTheme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('store-theme', root.dataset.storeTheme); } catch {}
        sync();
    });
}

for (const preview of document.querySelectorAll('[data-number-readable]')) {
    const input = preview.parentElement.querySelector('input[type=number]');
    if (!input) continue;
    const update = () => { preview.textContent = input.value !== '' && Number.isFinite(input.valueAsNumber) ? new Intl.NumberFormat('fa-IR', {maximumFractionDigits: 3}).format(input.valueAsNumber) : ''; };
    input.addEventListener('input', update);
    update();
}

// Admin live pricing preview
                    document.addEventListener('DOMContentLoaded', () => {
                        const panel = document.querySelector('[data-live-price]');
                        if (!panel) return;
                        const form = panel.closest('form');
                        const format = new Intl.NumberFormat('fa-IR');
                        const read = name => {
                            const field = form.elements.namedItem(name);
                            const value = Number(field?.value);
                            return Number.isSafeInteger(value) && value >= 0 ? value : null;
                        };
                        const update = () => {
                            const rate = Number(panel.dataset.rate);
                            const weight = read('milligrams'), labor = read('labor');
                            const profitBps = read('profit_bps'), discountBps = read('discount_bps');
                            const outputs = panel.querySelectorAll('[data-live-part]');
                            if (!rate || [weight, labor, profitBps, discountBps].includes(null) || profitBps > 10000 || discountBps > 10000) {
                                outputs.forEach(el => el.textContent = '—');
                                return;
                            }
                            const gold = Math.floor((rate * weight + 500) / 1000);
                            const cost = gold + labor;
                            const profit = Math.floor((cost * profitBps + 5000) / 10000);
                            const discount = Math.floor(profit * Math.max(discountBps, Number(panel.dataset.promo)) / 10000);
                            const tax = Math.floor(((labor + profit - discount) * Number(panel.dataset.tax) + 5000) / 10000);
                            const total = cost + profit - discount + tax;
                            const parts = {gold, labor, cost, profit, discount: -discount, tax, total};
                            outputs.forEach(el => el.textContent = format.format(parts[el.dataset.livePart]));
                        };
                        form.addEventListener('input', update);
                        form.addEventListener('change', update);
                        update();
                    });
