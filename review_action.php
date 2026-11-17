<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer']);
if($_SERVER['REQUEST_METHOD']!=='POST'||!csrf_valid()){http_response_code(400);exit('Your session expired. Please try again.');}
$orderId=ctype_digit(post_str('order_id'))?(int)post_str('order_id'):0;$rating=post_str('rating');$comment=post_str('comment');
if(!ctype_digit($rating)||(int)$rating<1||(int)$rating>5||mb_strlen($comment)>500){http_response_code(422);exit('Choose a rating from 1 to 5 and keep the comment under 500 characters.');}
$check=db()->prepare("select order_id from orders where order_id=? and buyer_id=? and order_status='Delivered'");$check->execute([$orderId,$_SESSION['user_id']]);
if(!$check->fetch()){http_response_code(403);exit('Only delivered orders can be reviewed.');}
try{$stmt=db()->prepare('insert into review (order_id,user_id,rating,comment) values (?,?,?,?)');$stmt->execute([$orderId,$_SESSION['user_id'],(int)$rating,$comment?:null]);}
catch(PDOException $ex){if($ex->getCode()==='23000')exit('This order already has a review.');error_log('Review failed: '.$ex->getMessage());http_response_code(500);exit('Could not save the review.');}
redirect('orders.php?reviewed=1');
