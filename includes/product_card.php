<?php
$cardViewer = current_user();
$productUrl = BASE_URL . 'product.php?id=' . (int) $p['product_id'];
?>
<article class="card">
    <span class="punch" aria-hidden="true"></span>
    <?php if ($cardViewer && in_array($cardViewer['role'], ['Buyer', 'Admin'], true)): ?>
        <form class="card-wish" method="post" action="<?= e(BASE_URL) ?>wishlist.php" data-wishlist-form data-product-name="<?= e($p['name']) ?>">
            <?= csrf_field() ?><input type="hidden" name="action" value="<?= !empty($p['saved']) ? 'remove' : 'add' ?>"><input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
            <button class="heart<?= !empty($p['saved']) ? ' is-saved' : '' ?>" type="submit" aria-pressed="<?= !empty($p['saved']) ? 'true' : 'false' ?>" aria-label="<?= !empty($p['saved']) ? 'Remove ' : 'Save ' ?><?= e($p['name']) ?> <?= !empty($p['saved']) ? 'from' : 'to' ?> wishlist"><?= !empty($p['saved']) ? '♥' : '♡' ?></button>
        </form>
    <?php elseif (!$cardViewer): ?>
        <a class="heart card-wish" href="<?= e(BASE_URL) ?>login.php?return=<?= rawurlencode('product.php?id=' . (int) $p['product_id']) ?>" aria-label="Sign in to save <?= e($p['name']) ?> to your wishlist">♡</a>
    <?php endif; ?>
    <a class="card-link" href="<?= e($productUrl) ?>">
    <?php if (!empty($p['img_url'])): ?>
        <img class="product-photo" src="<?= e(BASE_URL . ltrim($p['img_url'], '/')) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
    <?php else: ?>
        <div class="ph" role="img" aria-label="<?= e($p['name']) ?> (no photo yet)">No photo</div>
    <?php endif; ?>
    <span class="card-copy">
    <span class="card-name"><?= e($p['name']) ?></span>
    <span class="meta"><?= e($p['size'] . ' · ' . $p['condition_name'] . ' · ' . $p['color']) ?></span>
    <span class="card-price-row">
    <?php if (!empty($p['old_price'])): ?>
        <span><span class="price-tag"><?= e(peso($p['price'])) ?></span><span class="old"><?= e(peso($p['old_price'])) ?></span></span>
    <?php else: ?>
        <span class="price-tag"><?= e(peso($p['price'])) ?></span>
    <?php endif; ?>
    </span>
    <?php if (!empty($p['offers'])): ?><span class="tag tag-bargain">Bargain allowed</span><?php endif; ?>
    </span>
    </a>
</article>
