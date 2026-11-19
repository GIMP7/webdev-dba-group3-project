<?php /* One product card. Expects a row from fetch_product_cards(). The photo's alt text is the product name. */ ?>
<a class="card" href="<?= e(BASE_URL) ?>product.php?id=<?= (int) $p['product_id'] ?>">
    <?php if (!empty($p['img_url'])): ?>
        <img class="product-photo" src="<?= e(BASE_URL . ltrim($p['img_url'], '/')) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
    <?php else: ?>
        <div class="ph" role="img" aria-label="<?= e($p['name']) ?> (no photo yet)">No photo</div>
    <?php endif; ?>
    <span><?= e($p['name']) ?></span>
    <span class="meta"><?= e($p['size'] . ' · ' . $p['condition_name'] . ' · ' . $p['color'] . ' · ' . $p['shop']) ?></span>
    <span>
    <?php if (!empty($p['old_price'])): ?>
        <span class="sale"><?= e(peso($p['price'])) ?></span><span class="old"><?= e(peso($p['old_price'])) ?></span>
    <?php else: ?>
        <b><?= e(peso($p['price'])) ?></b>
    <?php endif; ?>
    </span>
    <?php if (!empty($p['offers'])): ?><span class="tag">Open to offers</span><?php endif; ?>
</a>
