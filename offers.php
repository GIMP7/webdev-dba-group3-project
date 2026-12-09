<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer', 'Seller']);
$me = current_user();
$errors = [];
$view = $me['role'] === 'Admin'
    ? (is_string($_GET['view'] ?? null) && in_array($_GET['view'], ['buyer', 'seller'], true) ? $_GET['view'] : (is_string($_POST['view'] ?? null) && in_array($_POST['view'], ['buyer', 'seller'], true) ? $_POST['view'] : 'buyer'))
    : strtolower($me['role']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $action = post_str('action');
        $offerId = ctype_digit(post_str('offer_id')) ? (int) post_str('offer_id') : 0;

        if ($view === 'buyer' && in_array($action, ['accept_counter', 'reject_counter'], true)) {
            $pdo = db();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("select co.counter_id from counter_offer co join offer o on o.offer_id=co.offer_id where co.offer_id=? and o.buyer_id=? and o.status='Countered' and (o.date_expiry is null or o.date_expiry>=curdate()) and co.status='Pending' order by co.counter_id desc limit 1 for update");
            $stmt->execute([$offerId, $me['user_id']]);
            $counterId = $stmt->fetchColumn();
            if (!$counterId) {
                $pdo->rollBack();
                $errors[] = 'No pending counteroffer was found.';
            } else {
                $status = $action === 'accept_counter' ? 'Accepted' : 'Rejected';
                $update = $pdo->prepare('update counter_offer set status=? where counter_id=?');
                $update->execute([$status, $counterId]);
                $pdo->commit();
                redirect('offers.php?view=buyer&updated=1');
            }
        } elseif ($view === 'seller' && in_array($action, ['accept', 'reject', 'counter'], true)) {
            $stmt = db()->prepare("select o.offer_id,p.price listing_price from offer o join product p on p.product_id=o.product_id where o.offer_id=? and p.seller_id=? and o.status='Pending' and (o.date_expiry is null or o.date_expiry>=curdate()) and p.status='Available'");
            $stmt->execute([$offerId, $me['user_id']]);
            $ownedOffer = $stmt->fetch();
            if (!$ownedOffer) {
                $errors[] = 'That offer is no longer available.';
            } elseif ($action === 'counter') {
                $amount = post_str('counter_price');
                $message = post_str('message');
                if (!preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D', $amount) || (float) $amount <= 0 || (float) $amount > (float) $ownedOffer['listing_price'] || mb_strlen($message) > 255) {
                    $errors[] = 'Enter a valid counteroffer, no more than the listing price, and a message under 255 characters.';
                } else {
                    $pdo = db();
                    $pdo->beginTransaction();
                    $update = $pdo->prepare("update offer set status='Countered' where offer_id=? and status='Pending'");
                    $update->execute([$offerId]);
                    if ($update->rowCount()) {
                        $insert = $pdo->prepare('insert into counter_offer (offer_id,counter_price,message) values (?,?,?)');
                        $insert->execute([$offerId, $amount, $message ?: null]);
                        $pdo->commit();
                        redirect('offers.php?view=seller&updated=1');
                    }
                    $pdo->rollBack();
                    $errors[] = 'Offer status changed. Refresh and try again.';
                }
            } else {
                $status = $action === 'accept' ? 'Accepted' : 'Rejected';
                $update = db()->prepare("update offer set status=? where offer_id=? and status='Pending'");
                $update->execute([$status, $offerId]);
                redirect('offers.php?view=seller&updated=1');
            }
        }
    }
}

if ($view === 'buyer') {
    $stmt = db()->prepare("select o.offer_id,o.offered_price,case when o.status='Pending' and o.date_expiry<curdate() then 'Expired' else o.status end status,o.date_offered,p.product_name,p.product_id,co.counter_id,co.counter_price,case when o.date_expiry<curdate() and co.status='Pending' then 'Expired' else co.status end counter_status from offer o join product p on p.product_id=o.product_id left join counter_offer co on co.offer_id=o.offer_id where o.buyer_id=? order by o.offer_id desc,co.counter_id desc");
} else {
    $stmt = db()->prepare("select o.offer_id,o.offered_price,case when o.status='Pending' and o.date_expiry<curdate() then 'Expired' else o.status end status,o.date_offered,p.product_name,p.product_id,p.price listing_price,u.full_name buyer from offer o join product p on p.product_id=o.product_id join user u on u.user_id=o.buyer_id where p.seller_id=? order by o.offer_id desc");
}
$stmt->execute([$me['user_id']]);
$offers = $stmt->fetchAll();
$page_title = 'Offers – Halukay';
require __DIR__ . '/includes/header.php';
?>
<section class="sec">
    <?php if ($me['role'] === 'Admin'): ?><p class="view-switch"><a class="btn btn-light" href="<?= e(BASE_URL) ?>offers.php?view=buyer">Buyer view</a> <a class="btn btn-light" href="<?= e(BASE_URL) ?>offers.php?view=seller">Seller view</a></p><?php endif; ?>
    <h1><?= $view === 'buyer' ? 'My offers' : 'Offers to my shop' ?></h1>
    <?php if (isset($_GET['updated']) || isset($_GET['sent'])): ?><div class="msg ok" role="status"><?= isset($_GET['sent']) ? 'Offer submitted.' : 'Offer updated.' ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="msg err" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if (!$offers): ?>
        <p>No offers yet.</p>
    <?php else: ?>
        <div class="offer-list">
        <?php foreach ($offers as $offer): ?>
            <article class="offer-card">
                <p><a href="<?= e(BASE_URL) ?>product.php?id=<?= (int) $offer['product_id'] ?>"><b><?= e($offer['product_name']) ?></b></a><br><?= e(peso($offer['offered_price'])) ?> · <?= e($offer['status']) ?><?php if ($view === 'seller'): ?> · From <?= e($offer['buyer']) ?><?php endif; ?></p>
                <?php if ($view === 'seller' && $offer['status'] === 'Pending'): ?>
                    <div class="offer-actions">
                    <?php foreach (['accept' => 'Accept', 'reject' => 'Reject'] as $action => $label): ?>
                        <form class="inline-action" method="post" action="?view=seller"><?= csrf_field() ?><input type="hidden" name="view" value="seller"><input type="hidden" name="offer_id" value="<?= (int) $offer['offer_id'] ?>"><input type="hidden" name="action" value="<?= e($action) ?>"><button class="btn <?= $action === 'reject' ? 'btn-light' : '' ?>" type="submit"><?= e($label) ?></button></form>
                    <?php endforeach; ?>
                    </div>
                    <form class="counter-form" method="post" action="?view=seller"><?= csrf_field() ?><input type="hidden" name="view" value="seller"><input type="hidden" name="offer_id" value="<?= (int) $offer['offer_id'] ?>"><input type="hidden" name="action" value="counter"><label>Counter price ₱ <input type="number" name="counter_price" min="0.01" max="<?= e($offer['listing_price']) ?>" step="0.01" required></label><label>Message <input name="message" maxlength="255"></label><button class="btn" type="submit">Send counter</button></form>
                <?php endif; ?>
                <?php if ($view === 'buyer' && !empty($offer['counter_id'])): ?>
                    <p class="msg">Seller counter: <?= e(peso($offer['counter_price'])) ?> · <?= e($offer['counter_status']) ?></p>
                    <?php if ($offer['counter_status'] === 'Pending'): ?>
                        <div class="offer-actions">
                        <?php foreach (['accept_counter' => 'Accept counter', 'reject_counter' => 'Decline'] as $action => $label): ?>
                            <form class="inline-action" method="post" action="?view=buyer"><?= csrf_field() ?><input type="hidden" name="view" value="buyer"><input type="hidden" name="offer_id" value="<?= (int) $offer['offer_id'] ?>"><input type="hidden" name="action" value="<?= e($action) ?>"><button class="btn <?= $action === 'reject_counter' ? 'btn-light' : '' ?>" type="submit"><?= e($label) ?></button></form>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($view === 'buyer' && ($offer['status'] === 'Accepted' || ($offer['counter_status'] ?? '') === 'Accepted')): ?><form class="offer-next-step" method="post" action="<?= e(BASE_URL) ?>cart_action.php" data-cart-form><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$offer['product_id'] ?>"><button class="btn" type="submit">Add to cart</button><span data-cart-status class="sr-only" role="status"></span></form><?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
