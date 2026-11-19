<?php
// Make an offer on a listing that is open to offers.
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer']);
$buyerId = (int) $_SESSION['user_id'];
$errors = [];

$raw = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_str('product_id') : (is_string($_GET['product'] ?? null) ? $_GET['product'] : '');
$id = ctype_digit($raw) ? (int) $raw : 0;

$stmt = db()->prepare("select pro.product_id, pro.product_name name, pro.size, pro.item_condition condition_name, pro.price, pro.min_offer_price, usr.full_name shop,
                              (select img_url from product_image where product_id = pro.product_id order by image_id limit 1) img_url
                       from product pro join user usr on usr.user_id = pro.seller_id
                       where pro.product_id = ? and pro.status = 'Available' and pro.allow_bargain = 1 and pro.seller_id <> ?");
$stmt->execute([$id, $buyerId]);
$product = $stmt->fetch();
if (!$product) http_response_code(404);

$amount = '';
$message = '';
if ($product && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = post_str('offered_price');
    $message = post_str('message');
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif (!preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D', $amount) || (float) $amount <= 0) {
        $errors[] = 'Enter a valid amount, up to ₱99,999,999.99.';
    } elseif ((float) $amount > (float) $product['price']) {
        $errors[] = 'Your offer cannot be higher than the listed price of ' . peso($product['price']) . '.';
    } elseif ($product['min_offer_price'] !== null && (float) $amount < (float) $product['min_offer_price']) {
        $errors[] = 'That offer is too low for this seller. Try a higher amount.';
    }
    if (mb_strlen($message) > 255) $errors[] = 'Keep your message under 255 characters.';
    if (!$errors) {
        $dup = db()->prepare("select 1 from offer where product_id = ? and buyer_id = ? and status = 'Pending'");
        $dup->execute([$id, $buyerId]);
        if ($dup->fetch()) $errors[] = 'You already have a pending offer on this item. Wait for the seller to respond.';
    }
    if (!$errors) {
        $stmt = db()->prepare('insert into offer (product_id, buyer_id, offered_price, message, date_expiry) values (?, ?, ?, ?, date_add(curdate(), interval 7 day))');
        $stmt->execute([$id, $buyerId, $amount, $message ?: null]);
        redirect('offers.php?sent=1');
    }
}

$page_title = 'Make an offer – Halukay';
require __DIR__ . '/includes/header.php';
?>
<div class="formwrap">
<?php if (!$product): ?>
    <h1>Offer not available</h1>
    <p class="empty">This listing is not open to offers, or it has sold.</p>
    <a class="btn" href="<?= e(BASE_URL) ?>catalog.php">Browse listings</a>
<?php else: ?>
    <h1>Make an offer</h1>
    <div class="offer-summary">
        <?php if ($product['img_url']): ?><img src="<?= e(BASE_URL . ltrim($product['img_url'], '/')) ?>" alt="<?= e($product['name']) ?>">
        <?php else: ?><div class="ph" role="img" aria-label="<?= e($product['name']) ?> (no photo yet)">No photo</div><?php endif; ?>
        <div><b><?= e($product['name']) ?></b><br><span class="meta"><?= e($product['size'] . ' · ' . $product['condition_name'] . ' · ' . $product['shop']) ?></span><br>Listed at <b><?= e(peso($product['price'])) ?></b></div>
    </div>
    <?php if ($errors): ?><div class="msg err" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
        <label class="field">Your offer (₱) <span class="hint">no more than <?= e(peso($product['price'])) ?></span>
            <input type="number" name="offered_price" min="0.01" max="<?= e($product['price']) ?>" step="0.01" value="<?= e($amount) ?>" inputmode="decimal" required>
        </label>
        <label class="field">Message <span class="hint">optional</span>
            <input name="message" maxlength="255" value="<?= e($message) ?>">
        </label>
        <button class="btn" type="submit">Send offer</button>
    </form>
    <p class="alt"><a href="<?= e(BASE_URL) ?>product.php?id=<?= (int) $product['product_id'] ?>">Back to the listing</a></p>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
