// Fetch API: add to cart without reloading the page. Forms marked data-cart-form post to cart_action.php (JSON).
document.querySelectorAll('[data-cart-form]').forEach(function (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = form.querySelector('button');
        const status = document.querySelector('[data-cart-status]');
        const originalLabel = button.textContent;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Adding…';
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } });
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message || 'Could not update cart.');
            const count = document.querySelector('[data-cart-count]');
            if (count) {
                count.textContent = result.count;
                if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && typeof count.animate === 'function') {
                    count.animate([{ scale: 1 }, { scale: 1.22 }, { scale: 1 }], { duration: 340, easing: 'cubic-bezier(.2,.65,.3,1)' });
                }
            }
            status.textContent = result.message + ' Your cart has ' + result.count + (result.count === 1 ? ' item.' : ' items.');
            button.textContent = 'Added';
            window.setTimeout(function () {
                if (!button.disabled) button.textContent = originalLabel;
            }, 1600);
        } catch (error) {
            status.textContent = error.message || 'Could not update your cart. Please try again.';
            button.textContent = originalLabel;
        } finally {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    });
});

// Reveal content as it enters view; unsupported browsers and reduced-motion users get the static layout.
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
