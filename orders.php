<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer', 'Seller']);
$me = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $errors[] = 'Your session expired. Please try again.';
    elseif ($me['role'] === 'Seller') {
        $orderId = ctype_digit(post_str('order_id')) ? (int) post_str('order_id') : 0;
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

if ($me['role'] === 'Buyer') {
    $stmt = db()->prepare('select o.order_id,o.total_amount,o.order_status,o.date_ordered,u.full_name shop,p.method,p.payment_status,r.review_id from orders o join user u on u.user_id=o.seller_id left join payment p on p.order_id=o.order_id left join review r on r.order_id=o.order_id where o.buyer_id=? order by o.order_id desc');
} else {
    $stmt = db()->prepare('select o.order_id,o.total_amount,o.order_status,o.date_ordered,u.full_name buyer,p.method,p.payment_status from orders o join user u on u.user_id=o.buyer_id left join payment p on p.order_id=o.order_id where o.seller_id=? order by o.order_id desc');
}
$stmt->execute([$me['user_id']]);
$orders = $stmt->fetchAll();
$lineStmt = db()->prepare('select pro.product_name,oi.final_price from order_item oi join product pro on pro.product_id=oi.product_id where oi.order_id=?');
$page_title = 'Orders – Halukay';
require __DIR__ . '/includes/header.php';
?>
<section class="sec"><h1><?= $me['role'] === 'Buyer' ? 'My orders' : 'Orders for my shop' ?></h1>
<?php if (isset($_GET['placed'])): ?><div class="msg ok">Order placed. Thank you!</div><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><div class="msg ok">Order status updated.</div><?php endif; ?>
<?php if (isset($_GET['reviewed'])): ?><div class="msg ok">Review saved.</div><?php endif; ?>
<?php if ($errors): ?><div class="msg err"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if (!$orders): ?><p class="empty">No orders yet.</p><?php else: ?><div class="listing-list"><?php foreach ($orders as $order): ?>
<article class="order-card"><div class="listing-row"><b>Order #<?= (int) $order['order_id'] ?> · <?= e($me['role'] === 'Buyer' ? $order['shop'] : $order['buyer']) ?></b><span><?= e($order['date_ordered']) ?> · <?= e($order['order_status']) ?></span><b><?= e(peso($order['total_amount'])) ?></b></div>
<?php $lineStmt->execute([$order['order_id']]); foreach ($lineStmt->fetchAll() as $line): ?><p><?= e($line['product_name']) ?> · <?= e(peso($line['final_price'])) ?></p><?php endforeach; ?>
<p class="meta"><?= e($order['method'] ?? '') ?> payment · <?= e($order['payment_status'] ?? '') ?></p>
<?php if ($me['role'] === 'Seller' && $order['order_status'] !== 'Delivered'): $next = ['Pending' => 'Packed', 'Packed' => 'Shipped', 'Shipped' => 'Delivered'][$order['order_status']] ?? null; if ($next): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>"><input type="hidden" name="order_status" value="<?= e($next) ?>"><button class="btn" type="submit">Mark <?= e($next) ?></button></form><?php endif; endif; ?>
<?php if ($me['role'] === 'Buyer' && $order['order_status'] === 'Delivered' && !$order['review_id']): ?><form class="review-form" method="post" action="<?= e(BASE_URL) ?>review_action.php"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>"><label>Rate this order<select name="rating" required><option value="">Choose</option><?php for ($rating=5; $rating>=1; $rating--): ?><option value="<?= $rating ?>"><?= $rating ?> star<?= $rating===1?'':'s' ?></option><?php endfor; ?></select></label><textarea name="comment" maxlength="500" placeholder="Share a comment (optional)"></textarea><button class="btn" type="submit">Submit review</button></form><?php elseif ($me['role'] === 'Buyer' && !empty($order['review_id'])): ?><p class="meta">Review submitted.</p><?php endif; ?>
</article><?php endforeach; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
