<?php
require_once __DIR__ . '/includes/init.php';
$id = isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = db()->prepare("select pro.product_id, pro.seller_id, pro.product_name name, pro.description, pro.department, pro.size, pro.color,
                              pro.item_condition condition_name, pro.allow_bargain offers,
                              vpp.sale_price price, vpp.price listed_price, if(vpp.sale_price < vpp.price, vpp.price, null) old_price,
                              usr.full_name shop, cat.category_name category
                       from product pro
                       join v_product_pricing vpp on vpp.product_id = pro.product_id
                       join user usr on usr.user_id = pro.seller_id
                       join category cat on cat.category_id = pro.category_id
                       where pro.product_id = ? and pro.status = 'Available'");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) http_response_code(404);
$images = [];
if ($product) {
    $stmt = db()->prepare('select img_url from product_image where product_id = ? order by image_id');
    $stmt->execute([$id]);
    $images = $stmt->fetchAll();
}
$page_title = $product ? $product['name'] . ' – Halukay' : 'Listing not found – Halukay';
$viewer = current_user();
require __DIR__ . '/includes/header.php';
?>
<?php if (!$product): ?>
<section class="sec"><h1>Listing not found</h1><p class="empty">This item may have sold or been removed.</p><a href="<?= e(BASE_URL) ?>catalog.php">Browse listings</a></section>
<?php else: ?>
<section class="detail">
    <div class="detail-photos"><?php if ($images): foreach ($images as $image): ?><img class="detail-photo" src="<?= e(BASE_URL . ltrim($image['img_url'], '/')) ?>" alt="<?= e($product['name'] . ' — ' . $product['color'] . ', size ' . $product['size'] . ', ' . $product['condition_name']) ?>" loading="lazy"><?php endforeach; else: ?><div class="ph detail-photo">No photo</div><?php endif; ?></div>
    <div class="detail-info"><a class="back-link" href="<?= e(BASE_URL) ?>catalog.php">Back to shop</a>
        <p class="meta"><?= e($product['department']) ?> · <?= e($product['category']) ?></p>
        <h1><?= e($product['name']) ?></h1>
        <p><?php if ($product['old_price']): ?><span class="sale"><?= e(peso($product['price'])) ?></span> <span class="old"><?= e(peso($product['old_price'])) ?></span><?php else: ?><b><?= e(peso($product['price'])) ?></b><?php endif; ?></p>
        <p class="meta">Size: <?= e($product['size']) ?> · <?= e($product['condition_name']) ?> · <?= e($product['color']) ?></p>
        <p>Shop: <?= e($product['shop']) ?></p>
        <?php if ($product['description']): ?><p><?= nl2br(e($product['description'])) ?></p><?php endif; ?>
        <?php if ($product['offers']): ?><p class="tag">Open to offers</p><?php endif; ?>
        <?php if ($viewer && $viewer['role'] === 'Buyer' && (int) $viewer['user_id'] !== (int) $product['seller_id']): ?>
            <div class="product-actions">
                <form method="post" action="<?= e(BASE_URL) ?>cart_action.php" data-cart-form><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>"><button class="btn" type="submit">Add to cart</button></form>
                <form method="post" action="<?= e(BASE_URL) ?>wishlist.php"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>"><button class="btn btn-light" type="submit">Save to wishlist</button></form>
            </div>
            <?php if ($product['offers']): ?><p><a class="btn btn-light" href="<?= e(BASE_URL) ?>offer.php?product=<?= (int)$product['product_id'] ?>">Make an offer</a></p><?php endif; ?>
        <?php elseif (!$viewer): ?>
            <div class="msg"><p>Sign in to add this item to your cart or wishlist.</p><a class="btn" href="<?= e(BASE_URL) ?>login.php?return=<?= rawurlencode('product.php?id=' . (int)$product['product_id']) ?>">Sign in to shop</a></div>
        <?php elseif ($viewer['role'] === 'Seller' && (int)$viewer['user_id'] !== (int)$product['seller_id']): ?>
            <p class="msg">Buyer accounts can add items to a cart or wishlist.</p>
        <?php elseif ($viewer['role'] === 'Admin'): ?>
            <p class="msg">Admin accounts can manage listings but cannot purchase items.</p>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
