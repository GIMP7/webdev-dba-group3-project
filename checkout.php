<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer']);
$buyerId = (int) $_SESSION['user_id'];
$errors = [];

$addrStmt = db()->prepare('select address_id, street, city, province, postal_code from address where user_id=? order by address_id desc');
$addrStmt->execute([$buyerId]);
$addresses = $addrStmt->fetchAll();
$cartStmt = db()->prepare("select pro.product_id, pro.product_name name, pro.size, pro.item_condition condition_name, pro.seller_id,
                                  usr.full_name shop,
                                  (select img_url from product_image where product_id=pro.product_id order by image_id limit 1) img_url,
                                  coalesce((select co.counter_price from counter_offer co where co.offer_id=ofr.offer_id and co.status='Accepted' order by co.counter_id desc limit 1),ofr.offered_price,vpp.sale_price) price,
                                  ofr.offer_id
                           from cart_item ci join product pro on pro.product_id=ci.product_id join v_product_pricing vpp on vpp.product_id=pro.product_id join user usr on usr.user_id=pro.seller_id
                           left join offer ofr on ofr.offer_id=(select o.offer_id from offer o where o.product_id=pro.product_id and o.buyer_id=ci.user_id
                             and (o.status='Accepted' or (o.status='Countered' and exists(select 1 from counter_offer co2 where co2.offer_id=o.offer_id and co2.status='Accepted')))
                             order by o.offer_id desc limit 1)
                           where ci.user_id=? and pro.status='Available'");
$cartStmt->execute([$buyerId]);
$cart = $cartStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $errors[] = 'Your session expired. Please try again.';
    $addressId = ctype_digit(post_str('address_id')) ? (int) post_str('address_id') : 0;
    if (!$addressId) {
        $street = post_str('street');
        $city = post_str('city');
        $province = post_str('province');
        $postal = post_str('postal_code');
        if ($street === '' || mb_strlen($street) > 150 || $city === '' || mb_strlen($city) > 50 || $province === '' || mb_strlen($province) > 50 || ($postal !== '' && !preg_match('/^[0-9]{4}$/', $postal))) {
            $errors[] = 'Enter a complete delivery address (postal code must be 4 digits).';
        }
    }
    $method = post_str('method');
    if (!in_array($method, ['COD', 'Manual'], true)) $errors[] = 'Choose a payment method.';
    if (!$cart) $errors[] = 'Your cart has no available items.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            if ($addressId) {
                $check = $pdo->prepare('select address_id from address where address_id=? and user_id=?');
                $check->execute([$addressId, $buyerId]);
                if (!$check->fetch()) throw new RuntimeException('Choose one of your saved addresses.');
            } else {
                $insert = $pdo->prepare('insert into address (user_id,street,city,province,postal_code) values (?,?,?,?,?)');
                $insert->execute([$buyerId, $street, $city, $province, $postal ?: null]);
                $addressId = (int) $pdo->lastInsertId();
            }

            $ids = array_column($cart, 'product_id');
            sort($ids);
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $lock = $pdo->prepare("select pro.product_id,pro.seller_id,
                                          coalesce((select co.counter_price from counter_offer co where co.offer_id=ofr.offer_id and co.status='Accepted' order by co.counter_id desc limit 1),ofr.offered_price,vpp.sale_price) price,
                                          ofr.offer_id
                                   from product pro join v_product_pricing vpp on vpp.product_id=pro.product_id
                                   left join offer ofr on ofr.offer_id=(select o.offer_id from offer o where o.product_id=pro.product_id and o.buyer_id=?
                                     and (o.status='Accepted' or (o.status='Countered' and exists(select 1 from counter_offer co2 where co2.offer_id=o.offer_id and co2.status='Accepted')))
                                     order by o.offer_id desc limit 1)
                                   where pro.product_id in ($marks) and pro.status='Available' order by pro.product_id for update");
            $lock->execute(array_merge([$buyerId], $ids));
            $lockedItems = $lock->fetchAll();
            if (count($lockedItems) !== count($ids)) throw new RuntimeException('An item in your cart is no longer available. Review your cart.');

            $grouped = [];
            foreach ($lockedItems as $item) $grouped[$item['seller_id']][] = $item;
            $orderInsert = $pdo->prepare('insert into orders (buyer_id,seller_id,address_id,total_amount) values (?,?,?,?)');
            $itemInsert = $pdo->prepare('insert into order_item (order_id,product_id,offer_id,final_price) values (?,?,?,?)');
            $paymentInsert = $pdo->prepare('insert into payment (order_id,method,amount) values (?,?,?)');
            $sold = $pdo->prepare("update product set status='Sold' where product_id=? and status='Available'");
            foreach ($grouped as $sellerId => $items) {
                $total = array_sum(array_column($items, 'price'));
                $orderInsert->execute([$buyerId, (int) $sellerId, $addressId, $total]);
                $orderId = (int) $pdo->lastInsertId();
                foreach ($items as $item) {
                    $itemInsert->execute([$orderId, $item['product_id'], $item['offer_id'], $item['price']]);
                    $sold->execute([$item['product_id']]);
                    if ($sold->rowCount() !== 1) {
                        $checkSold = $pdo->prepare('select status from product where product_id=? for update');
                        $checkSold->execute([$item['product_id']]);
                        if ($checkSold->fetchColumn() !== 'Sold') throw new RuntimeException('An item was just purchased by someone else. Please review your cart.');
                    }
                }
                $paymentInsert->execute([$orderId, $method, $total]);
            }
            $remove = $pdo->prepare('delete from cart_item where user_id=?');
            $remove->execute([$buyerId]);
            $pdo->commit();
            redirect('orders.php?placed=1');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($ex instanceof RuntimeException) $errors[] = $ex->getMessage();
            else { error_log('Checkout failed: ' . $ex->getMessage()); $errors[] = 'Checkout could not be completed. Please try again.'; }
        }
    }
}
$total = array_sum(array_column($cart, 'price'));
$page_title = 'Checkout – Halukay';
require __DIR__ . '/includes/header.php';
?>
<section class="sec"><h1>Checkout</h1>
<?php if ($errors): ?><div class="msg err" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if (!$cart): ?><p class="empty">No available items to check out. <a href="<?= e(BASE_URL) ?>cart.php">Return to cart</a>.</p><?php else: ?>
<p><?= count($cart) ?> item(s) · Estimated total <?= e(peso($total)) ?>. Each shop ships in a separate order.</p>
<div class="checkout-layout">
<section class="checkout-summary" aria-labelledby="summary-title"><h2 id="summary-title">Order summary</h2><?php $byShop = []; foreach ($cart as $item) $byShop[$item['seller_id']]['items'][] = $item; foreach ($byShop as $group): ?><div class="checkout-shop"><h3>From <?= e($group['items'][0]['shop']) ?></h3><?php $shopTotal = 0; foreach ($group['items'] as $item): $shopTotal += (float)$item['price']; ?><div class="listing-row"><div class="listing-item"><?php if ($item['img_url']): ?><img class="item-thumb" src="<?= e(BASE_URL . ltrim($item['img_url'], '/')) ?>" alt="" loading="lazy"><?php endif; ?><span><b><?= e($item['name']) ?></b><span class="meta"> · <?= e($item['size']) ?> · <?= e($item['condition_name']) ?></span></span></div><b><?= e(peso($item['price'])) ?></b></div><?php endforeach; ?><p class="shop-subtotal">Shop subtotal <b><?= e(peso($shopTotal)) ?></b></p></div><?php endforeach; ?><p class="checkout-total">Estimated total <b><?= e(peso($total)) ?></b></p></section>
<form class="formwrap checkout-form" method="post"><?= csrf_field() ?>
    <?php if ($addresses): ?><label class="field">Saved delivery address<select name="address_id"><option value="">Choose a saved address or enter a new one</option><?php foreach ($addresses as $address): ?><option value="<?= (int) $address['address_id'] ?>"><?= e($address['street'] . ', ' . $address['city'] . ', ' . $address['province'] . ' ' . $address['postal_code']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <details class="new-address"<?= $addresses ? '' : ' open' ?>><summary>Use a new delivery address</summary><fieldset><legend>Delivery details</legend>
        <label class="field">Street<input name="street" maxlength="150"></label>
        <label class="field">City<input name="city" maxlength="50"></label>
        <label class="field">Province<input name="province" maxlength="50"></label>
        <label class="field">Postal code<input name="postal_code" inputmode="numeric" maxlength="4"></label>
    </fieldset></details>
    <label class="field">Payment method<select name="method" required><option value="COD">Cash on delivery</option><option value="Manual">Manual payment</option></select></label>
    <button class="btn" type="submit">Place order</button>
</form>
</div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
