<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer']);
if($_SERVER['REQUEST_METHOD']!=='POST'||!csrf_valid()){http_response_code(400);exit('Your session expired. Please try again.');}
$id=ctype_digit(post_str('product_id'))?(int)post_str('product_id'):0;$amount=post_str('offered_price');$message=post_str('message');
if(!preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D',$amount)||(float)$amount<=0||mb_strlen($message)>255){http_response_code(422);exit('Enter a valid offer up to ₱99,999,999.99 and a message under 255 characters.');}
$stmt=db()->prepare("select product_id,min_offer_price,price from product where product_id=? and status='Available' and allow_bargain=1 and seller_id<>?");$stmt->execute([$id,$_SESSION['user_id']]);$product=$stmt->fetch();
if(!$product){http_response_code(404);exit('This listing is not open for offers.');}
if((float)$amount>(float)$product['price']||($product['min_offer_price']!==null&&(float)$amount<(float)$product['min_offer_price'])){http_response_code(422);exit('Offer must be at or above the seller minimum and no more than the listed price.');}
$stmt=db()->prepare("insert into offer (product_id,buyer_id,offered_price,message,date_expiry) values (?,?,?,?,date_add(curdate(),interval 7 day))");$stmt->execute([$id,$_SESSION['user_id'],$amount,$message?:null]);redirect('offers.php?sent=1');
