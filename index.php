<?php
$page_title = 'Halukay – Pre-loved fashion from thrift sellers';
require __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/queries.php';

$new_arrivals = fetch_product_cards('', [], 'pro.arrival_date desc, pro.product_id desc', 8);
$price_drops = fetch_product_cards('vpp.sale_price < vpp.price', [], 'pro.arrival_date desc, pro.product_id desc', 8);
?>
<h1 class="sr-only">Halukay</h1>
<section class="sec" id="new-arrivals">
    <div class="sh"><h2>New arrivals</h2><a href="<?= e(BASE_URL) ?>catalog.php">View all</a></div>
    <div class="grid">
        <?php if ($new_arrivals): ?>
            <?php foreach ($new_arrivals as $p) { include __DIR__ . '/includes/product_card.php'; } ?>
        <?php else: ?>
            <p class="empty">No available listings yet. Check back soon.</p>
        <?php endif; ?>
    </div>
</section>

<section class="sec">
    <div class="sh"><h2>Price drops</h2></div>
    <div class="grid">
        <?php if ($price_drops): ?>
            <?php foreach ($price_drops as $p) { include __DIR__ . '/includes/product_card.php'; } ?>
        <?php else: ?>
            <p class="empty">No discounted listings right now.</p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
