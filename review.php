<?php
// Write a review for a delivered order.
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer']);
$buyerId = (int) $_SESSION['user_id'];
$errors = [];

$raw = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_str('order_id') : (is_string($_GET['order'] ?? null) ? $_GET['order'] : '');
$orderId = ctype_digit($raw) ? (int) $raw : 0;

$stmt = db()->prepare("select o.order_id, o.total_amount, o.date_ordered, usr.full_name shop, (select count(*) from review where order_id = o.order_id) reviewed
                       from orders o join user usr on usr.user_id = o.seller_id
                       where o.order_id = ? and o.buyer_id = ? and o.order_status = 'Delivered'");
$stmt->execute([$orderId, $buyerId]);
$order = $stmt->fetch();
if (!$order) http_response_code(404);

$rating = '';
$comment = '';
if ($order && !$order['reviewed'] && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = post_str('rating');
    $comment = post_str('comment');
    if (!csrf_valid()) $errors[] = 'Your session expired. Please try again.';
    if (!ctype_digit($rating) || (int) $rating < 1 || (int) $rating > 5) $errors[] = 'Choose a rating from 1 to 5.';
    if (mb_strlen($comment) > 500) $errors[] = 'Keep your comment under 500 characters.';
    if (!$errors) {
        try {
            $stmt = db()->prepare('insert into review (order_id, user_id, rating, comment) values (?, ?, ?, ?)');
            $stmt->execute([$orderId, $buyerId, (int) $rating, $comment ?: null]);
            redirect('orders.php?reviewed=1');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') $errors[] = 'This order already has a review.';
            else { error_log('Review failed: ' . $ex->getMessage()); $errors[] = 'Could not save the review. Please try again.'; }
        }
    }
}
$lines = [];
if ($order) {
    $stmt = db()->prepare('select pro.product_name from order_item oi join product pro on pro.product_id = oi.product_id where oi.order_id = ?');
    $stmt->execute([$orderId]);
    $lines = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

$page_title = 'Review your order – Halukay';
require __DIR__ . '/includes/header.php';
?>
<div class="formwrap">
<?php if (!$order): ?>
    <h1>Review not available</h1>
    <p class="empty">Only your delivered orders can be reviewed.</p>
    <a class="btn" href="<?= e(BASE_URL) ?>orders.php">Back to orders</a>
<?php elseif ($order['reviewed']): ?>
    <h1>Already reviewed</h1>
    <p class="empty">You have already reviewed order #<?= (int) $order['order_id'] ?>.</p>
    <a class="btn" href="<?= e(BASE_URL) ?>orders.php">Back to orders</a>
<?php else: ?>
    <h1>Review your order</h1>
    <p class="meta">Order #<?= (int) $order['order_id'] ?> from <?= e($order['shop']) ?> · <?= e($order['date_ordered']) ?> · <?= e(peso($order['total_amount'])) ?></p>
    <ul class="meta"><?php foreach ($lines as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
    <?php if ($errors): ?><div class="msg err" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
        <label class="field">Rating
            <select name="rating" required>
                <option value="">Choose a rating</option>
                <?php for ($r = 5; $r >= 1; $r--): ?><option value="<?= $r ?>"<?= $rating === (string) $r ? ' selected' : '' ?>><?= $r ?> star<?= $r === 1 ? '' : 's' ?></option><?php endfor; ?>
            </select>
        </label>
        <label class="field">Comment <span class="hint">optional, up to 500 characters</span>
            <textarea name="comment" maxlength="500" rows="4"><?= e($comment) ?></textarea>
        </label>
        <button class="btn" type="submit">Submit review</button>
    </form>
    <p class="alt"><a href="<?= e(BASE_URL) ?>orders.php">Back to orders</a></p>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
