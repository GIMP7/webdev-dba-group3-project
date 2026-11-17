</main>
<div class="sr-only" data-cart-status aria-live="polite"></div>
<script>
document.querySelectorAll('[data-cart-form]').forEach(form => form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('button');
    button.disabled = true;
    try {
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } });
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.message || 'Could not update cart.');
        const link = document.querySelector('[data-cart-link]');
        if (link) link.textContent = `Cart (${result.count})`;
        document.querySelector('[data-cart-status]').textContent = result.message;
        button.textContent = result.message;
    } catch (error) { document.querySelector('[data-cart-status]').textContent = error.message; }
    finally { button.disabled = false; }
}));
</script>
<footer class="foot"><span>Halukay · Sell on Halukay · Help</span><span>&copy; <?= date('Y') ?> Halukay</span></footer></div></body></html>
