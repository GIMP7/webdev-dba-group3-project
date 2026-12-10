<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer', 'Seller']);
$me = current_user();
$errors = [];
$view = $me['role'] === 'Admin'
    ? (is_string($_GET['view'] ?? null) && in_array($_GET['view'], ['buyer', 'seller'], true) ? $_GET['view'] : (is_string($_POST['view'] ?? null) && in_array($_POST['view'], ['buyer', 'seller'], true) ? $_POST['view'] : 'buyer'))
    : strtolower($me['role']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $errors[] = 'Your session expired. Please try again.';
    elseif ($view === 'seller') {
        $orderId = ctype_digit(post_str('order_id')) ? (int) post_str('order_id') : 0;
        if (post_str('action') === 'mark_paid') {
            $stmt = db()->prepare("update payment pay join orders o on o.order_id=pay.order_id set pay.payment_status='Paid', pay.date_paid=curdate() where o.order_id=? and o.seller_id=? and pay.payment_status='Pending'");
            $stmt->execute([$orderId, $me['user_id']]);
            if (!$stmt->rowCount()) $errors[] = 'Payment could not be marked as paid.';
            else redirect('orders.php?view=seller&payment_updated=1');
        } else {
            $nextStatus = post_str('order_status');
            $transitions = ['Pending' => 'Packed', 'Packed' => 'Shipped', 'Shipped' => 'Delivered'];
            $stmt = db()->prepare('select order_status from orders where order_id=? and seller_id=?');
            $stmt->execute([$orderId, $me['user_id']]);
            $currentStatus = $stmt->fetchColumn();
            if (!$currentStatus || !isset($transitions[$currentStatus]) || $transitions[$currentStatus] !== $nextStatus) {
                $errors[] = 'That order status change is not allowed.';
            } else {
                $stmt = db()->prepare('update orders set order_status=? where order_id=? and seller_id=? and order_status=?');
                $stmt->execute([$nextStatus, $orderId, $me['user_id'], $currentStatus]);
                redirect('orders.php?updated=1');
            }
        }
    }
}

if ($view === 'buyer') {
    $stmt = db()->prepare('select o.order_id,o.total_amount,o.order_status,o.date_ordered,u.full_name shop,p.method,p.payment_status,r.review_id from orders o join user u on u.user_id=o.seller_id left join payment p on p.order_id=o.order_id left join review r on r.order_id=o.order_id where o.buyer_id=? order by o.order_id desc');
} else {
    $stmt = db()->prepare('select o.order_id,o.total_amount,o.order_status,o.date_ordered,u.full_name buyer,u.contact buyer_contact,p.method,p.payment_status,a.street,a.city,a.province,a.postal_code from orders o join user u on u.user_id=o.buyer_id join address a on a.address_id=o.address_id left join payment p on p.order_id=o.order_id where o.seller_id=? order by o.order_id desc');
}
$stmt->execute([$me['user_id']]);
$orders = $stmt->fetchAll();
$lineStmt = db()->prepare('select pro.product_name,oi.final_price from order_item oi join product pro on pro.product_id=oi.product_id where oi.order_id=?');
$page_title = 'Orders – Halukay';
require __DIR__ . '/includes/header.php';
?>
<section class="sec">
<?php if ($me['role'] === 'Admin'): ?><p>View: <a href="<?= e(BASE_URL) ?>orders.php?view=buyer">Buyer orders</a> · <a href="<?= e(BASE_URL) ?>orders.php?view=seller">Seller orders</a></p><?php endif; ?>
<h1><?= $view === 'buyer' ? 'My orders' : 'Orders for my shop' ?></h1>
<?php if (isset($_GET['placed'])): ?><div class="msg ok">Order placed. Thank you!</div><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><div class="msg ok">Order status updated.</div><?php endif; ?>
<?php if (isset($_GET['payment_updated'])): ?><div class="msg ok">Payment marked as paid.</div><?php endif; ?>
<?php if (isset($_GET['reviewed'])): ?><div class="msg ok">Review saved.</div><?php endif; ?>
<?php if ($errors): ?><div class="msg err" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if (!$orders): ?><p class="empty">No orders yet.</p><?php else: ?><div class="listing-list"><?php foreach ($orders as $order): ?>
<article class="order-card"><header class="order-heading"><b>Order #<?= (int) $order['order_id'] ?> · <?= e($view === 'buyer' ? $order['shop'] : $order['buyer']) ?></b><span class="order-meta"><time datetime="<?= e($order['date_ordered']) ?>"><?= e($order['date_ordered']) ?></time><span class="status-pill status-<?= e(strtolower($order['order_status'])) ?>"><?= e($order['order_status']) ?></span></span><b class="order-total"><?= e(peso($order['total_amount'])) ?></b></header>
<?php if ($view === 'seller'): ?><section class="shipping-details" aria-label="Delivery details"><h2>Ship to</h2><p><b><?= e($order['buyer']) ?></b><?php if (!empty($order['buyer_contact'])): ?> · <?= e($order['buyer_contact']) ?><?php endif; ?></p><p><?= e($order['street']) ?>, <?= e($order['city']) ?>, <?= e($order['province']) ?> <?= e($order['postal_code'] ?? '') ?></p></section><?php endif; ?>
<?php $lineStmt->execute([$order['order_id']]); foreach ($lineStmt->fetchAll() as $line): ?><p><?= e($line['product_name']) ?> · <?= e(peso($line['final_price'])) ?></p><?php endforeach; ?>
<p class="meta"><?= e($order['method'] ?? '') ?> payment · <?= e($order['payment_status'] ?? '') ?></p>
<?php if ($view === 'seller' && $order['order_status'] !== 'Delivered'): $next = ['Pending' => 'Packed', 'Packed' => 'Shipped', 'Shipped' => 'Delivered'][$order['order_status']] ?? null; if ($next): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="view" value="seller"><input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>"><input type="hidden" name="order_status" value="<?= e($next) ?>"><button class="btn" type="submit">Mark <?= e($next) ?></button></form><?php endif; endif; ?>
<?php if ($view === 'seller' && $order['payment_status'] === 'Pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="view" value="seller"><input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>"><input type="hidden" name="action" value="mark_paid"><button class="btn btn-light" type="submit">Mark payment received</button></form><?php endif; ?>
<?php if ($view === 'buyer' && $order['order_status'] === 'Delivered' && !$order['review_id']): ?><a class="btn btn-light btn-sm review-link" href="<?= e(BASE_URL) ?>review.php?order=<?= (int) $order['order_id'] ?>">Write a review</a><?php elseif ($view === 'buyer' && !empty($order['review_id'])): ?><p class="meta review-done">Review submitted</p><?php endif; ?>
</article><?php endforeach; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
