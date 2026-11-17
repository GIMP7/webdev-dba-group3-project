<?php /* One product card. Expects a row from fetch_product_cards(). */ ?>
<a class="card" href="<?= e(BASE_URL) ?>product.php?id=<?= (int) $p['product_id'] ?>">
    <?php if (!empty($p['img_url'])): ?>
        <img class="product-photo" src="<?= e(BASE_URL . ltrim($p['img_url'], '/')) ?>" alt="<?= e($p['name']) ?>">
    <?php else: ?>
        <div class="ph" aria-label="No product photo">Photo coming soon</div>
    <?php endif; ?>
    <span><?= e($p['name']) ?></span>
    <span class="meta"><?= e($p['size'] . ' · ' . $p['condition_name'] . ' · ' . $p['color'] . ' · ' . $p['shop']) ?></span>
    <span>
    <?php if (!empty($p['old_price'])): ?>
        <span class="sale">₱<?= number_format($p['price']) ?></span><span class="old">₱<?= number_format($p['old_price']) ?></span>
    <?php else: ?>
        <b>₱<?= number_format($p['price']) ?></b>
    <?php endif; ?>
    </span>
    <?php if (!empty($p['offers'])): ?><span class="tag">Open to offers</span><?php endif; ?>
</a>
