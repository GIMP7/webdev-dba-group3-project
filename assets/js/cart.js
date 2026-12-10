async function postJson(form) {
    const response = await fetch(form.getAttribute('action'), {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' }
    });
    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('application/json')) {
        throw new Error(response.status === 401 || response.status === 403
            ? 'Please sign in again to continue.'
            : 'The request could not be completed. Refresh the page and try again.');
    }
    let result;
    try { result = await response.json(); }
    catch (_) { throw new Error('Your session may have expired. Please sign in again, then retry.'); }
    if (!response.ok || !result.ok) throw new Error(result.message || 'The request could not be completed.');
    return result;
}

document.querySelectorAll('[data-cart-form]').forEach(function (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = form.querySelector('button');
        const status = document.querySelector('[data-action-status]');
        const originalLabel = button.textContent;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Adding…';
        try {
            const result = await postJson(form);
            const count = document.querySelector('[data-cart-count]');
            if (count) {
                count.textContent = result.count;
                if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && typeof count.animate === 'function') {
                    count.animate([{ scale: 1 }, { scale: 1.22 }, { scale: 1 }], { duration: 340, easing: 'cubic-bezier(.2,.65,.3,1)' });
                }
            }
            if (status) status.textContent = result.message + ' Your cart has ' + result.count + (result.count === 1 ? ' item.' : ' items.');
            button.textContent = 'Added';
        } catch (error) {
            if (status) status.textContent = error.message;
            button.textContent = originalLabel;
        } finally {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    });
});

document.querySelectorAll('[data-wishlist-form]').forEach(function (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = form.querySelector('button');
        const action = form.querySelector('input[name="action"]');
        const status = document.querySelector('[data-action-status]');
        button.disabled = true;
        try {
            const result = await postJson(form);
            const saved = result.action === 'add';
            action.value = saved ? 'remove' : 'add';
            button.textContent = saved ? '♥' : '♡';
            button.classList.toggle('is-saved', saved);
            button.setAttribute('aria-pressed', String(saved));
            button.setAttribute('aria-label', (saved ? 'Remove ' : 'Save ') + form.dataset.productName + (saved ? ' from' : ' to') + ' wishlist');
            const count = document.querySelector('[data-wishlist-count]');
            if (count) count.textContent = result.count;
            if (status) status.textContent = result.message;
        } catch (error) {
            if (status) status.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
});

// Keep the existing reveal motion progressive and reduced-motion aware.
if (window.matchMedia('(prefers-reduced-motion: no-preference)').matches && 'IntersectionObserver' in window) {
    const revealTargets = document.querySelectorAll('.hero-copy, .hero-art, .section-heading, .department-tile, .grid .card, .seller-banner, .detail-photos, .detail-info, .offer-card, .checkout-summary');
    document.documentElement.classList.add('motion-ready');
    revealTargets.forEach(function (element, index) {
        element.classList.add('reveal');
        element.style.setProperty('--reveal-delay', Math.min((index % 4) * 60, 180) + 'ms');
    });
    const revealObserver = new IntersectionObserver(function (entries, observer) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -40px 0px', threshold: 0.08 });
    revealTargets.forEach(function (element) { revealObserver.observe(element); });
}
