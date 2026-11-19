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
            const link = document.querySelector('[data-cart-link]');
            if (link) link.textContent = 'Cart (' + result.count + ')';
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
