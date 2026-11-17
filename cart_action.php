<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer']);
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) { http_response_code(400); echo json_encode(['ok'=>false,'message'=>'Session expired. Refresh and try again.']); exit; }
$id=ctype_digit(post_str('product_id'))?(int)post_str('product_id'):0;
$action=post_str('action');
if ($action==='add' && $id) {
    $available=db()->prepare("select product_id from product where product_id=? and status='Available'");
    $available->execute([$id]);
    if (!$available->fetch()) { http_response_code(404); echo json_encode(['ok'=>false,'message'=>'This listing is no longer available.']); exit; }
    $stmt=db()->prepare("insert into cart_item (user_id,product_id) select ?,product_id from product where product_id=? and status='Available' on duplicate key update date_added=curdate()");
    $stmt->execute([$_SESSION['user_id'],$id]);
} elseif ($action==='remove' && $id) {
    $stmt=db()->prepare('delete from cart_item where user_id=? and product_id=?'); $stmt->execute([$_SESSION['user_id'],$id]);
} else { http_response_code(422); echo json_encode(['ok'=>false,'message'=>'Invalid cart action.']); exit; }
$stmt=db()->prepare('select count(*) from cart_item where user_id=?'); $stmt->execute([$_SESSION['user_id']]);
echo json_encode(['ok'=>true,'count'=>(int)$stmt->fetchColumn(),'message'=>$action==='add'?'Added to cart.':'Removed from cart.']);
