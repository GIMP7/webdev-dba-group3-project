<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer']);
$userId = (int) $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    if (!csrf_valid()) {
        http_response_code(400);
        if ($wantsJson) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>false,'message'=>'Your session expired. Refresh and try again.']); exit; }
        exit('Your session expired. Please try again.');
    }
    $productId = ctype_digit(post_str('product_id')) ? (int) post_str('product_id') : 0;
    $action = post_str('action');
    if ($action === 'remove') { $stmt = db()->prepare('delete from wishlist where user_id=? and product_id=?'); $stmt->execute([$userId,$productId]); }
    elseif ($action === 'add' && $productId) { $stmt = db()->prepare("insert ignore into wishlist (user_id,product_id) select ?,product_id from product where product_id=? and status='Available'"); $stmt->execute([$userId,$productId]); }
    else { http_response_code(422); if ($wantsJson) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>false,'message'=>'Invalid wishlist action.']); exit; } }
    if ($wantsJson) {
        $count = db()->prepare('select count(*) from wishlist where user_id=?');
        $count->execute([$userId]);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok'=>true,'action'=>$action,'count'=>(int)$count->fetchColumn(),'message'=>$action==='add'?'Saved to wishlist.':'Removed from wishlist.']);
        exit;
    }
    redirect('wishlist.php?updated=1');
}
$stmt = db()->prepare("select pro.product_id, pro.product_name name, pro.size, pro.item_condition condition_name, vpp.sale_price price, usr.full_name shop,
                              (select img_url from product_image where product_id=pro.product_id order by image_id limit 1) img_url
                       from wishlist w join product pro on pro.product_id=w.product_id join user usr on usr.user_id=pro.seller_id
                       join v_product_pricing vpp on vpp.product_id=pro.product_id where w.user_id=? and pro.status='Available' order by pro.product_id desc");
$stmt->execute([$userId]); $items = $stmt->fetchAll();
$page_title='Your wishlist – Halukay'; require __DIR__ . '/includes/header.php';
?>
<section class="sec"><h1>Your wishlist</h1><?php if (!$items): ?><p class="empty">Your wishlist is empty.</p><?php else: ?><div class="listing-list"><?php foreach ($items as $item): ?><div class="listing-row"><a class="listing-item" href="<?= e(BASE_URL) ?>product.php?id=<?= (int)$item['product_id'] ?>"><?php if ($item['img_url']): ?><img class="item-thumb" src="<?= e(BASE_URL . ltrim($item['img_url'], '/')) ?>" alt="<?= e($item['name']) ?>" loading="lazy"><?php endif; ?><span><b><?= e($item['name']) ?></b><span class="meta"> · <?= e($item['size']) ?> · <?= e($item['condition_name']) ?> · <?= e($item['shop']) ?></span></span></a><b><?= e(peso($item['price'])) ?></b><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>"><button class="linkbtn" type="submit">Remove</button></form></div><?php endforeach; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
