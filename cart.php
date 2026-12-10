<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer']);
$userId = (int) $_SESSION['user_id'];
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { http_response_code(400); $message = 'Your session expired. Please try again.'; }
    else {
        $action = post_str('action'); $productId = ctype_digit(post_str('product_id')) ? (int) post_str('product_id') : 0;
        if ($action === 'remove') {
            $stmt = db()->prepare('delete from cart_item where user_id=? and product_id=?'); $stmt->execute([$userId,$productId]);
            redirect('cart.php?updated=1');
        }
    }
}
$stmt = db()->prepare("select pro.product_id, pro.product_name name, pro.size, pro.item_condition condition_name,
                              coalesce((select co.counter_price from counter_offer co where co.offer_id=ofr.offer_id and co.status='Accepted' order by co.counter_id desc limit 1),ofr.offered_price,vpp.sale_price) price,
                              usr.full_name shop,
                              (select img_url from product_image where product_id=pro.product_id order by image_id limit 1) img_url
                       from cart_item ci join product pro on pro.product_id=ci.product_id
                       join user usr on usr.user_id=pro.seller_id join v_product_pricing vpp on vpp.product_id=pro.product_id
                       left join offer ofr on ofr.offer_id=(select o.offer_id from offer o where o.product_id=pro.product_id and o.buyer_id=ci.user_id
                         and (o.status='Accepted' or (o.status='Countered' and exists(select 1 from counter_offer co2 where co2.offer_id=o.offer_id and co2.status='Accepted')))
                         order by o.offer_id desc limit 1)
                       where ci.user_id=? and pro.status='Available' order by ci.date_added desc");
$stmt->execute([$userId]); $items = $stmt->fetchAll();
$subtotal = array_sum(array_map(static fn($item) => (float) $item['price'], $items));
$page_title = 'Your cart – Halukay'; require __DIR__ . '/includes/header.php';
?>
<section class="sec"><h1>Your cart</h1>
<?php if (isset($_GET['added'])): ?><div class="msg ok">Item added to your cart.</div><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><div class="msg ok">Cart updated.</div><?php endif; ?>
<?php if ($message): ?><div class="msg err" role="alert"><?= e($message) ?></div><?php endif; ?>
<?php if ($items): ?><div class="listing-list"><?php foreach ($items as $item): ?><div class="listing-row"><a class="listing-item" href="<?= e(BASE_URL) ?>product.php?id=<?= (int)$item['product_id'] ?>"><?php if ($item['img_url']): ?><img class="item-thumb" src="<?= e(BASE_URL . ltrim($item['img_url'], '/')) ?>" alt="<?= e($item['name']) ?>" loading="lazy"><?php endif; ?><span><b><?= e($item['name']) ?></b><span class="meta"> · <?= e($item['size']) ?> · <?= e($item['condition_name']) ?> · <?= e($item['shop']) ?></span></span></a><b><?= e(peso($item['price'])) ?></b><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>"><button class="linkbtn" type="submit">Remove</button></form></div><?php endforeach; ?></div>
<p class="cart-subtotal"><span>Subtotal</span><b><?= e(peso($subtotal)) ?></b></p>
<p><a class="btn" href="<?= e(BASE_URL) ?>checkout.php">Continue to checkout</a></p>
<?php else: ?><p class="empty">Your cart is empty. <a href="<?= e(BASE_URL) ?>catalog.php">Browse listings</a>.</p><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
