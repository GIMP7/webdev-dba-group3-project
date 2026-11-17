<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Buyer','Seller']);
$me=current_user(); $errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!csrf_valid()) $errors[]='Your session expired. Please try again.';
    else {
        $action=post_str('action'); $offerId=ctype_digit(post_str('offer_id'))?(int)post_str('offer_id'):0;
        if($me['role']==='Buyer' && in_array($action,['accept_counter','reject_counter'],true)){
            $pdo=db(); $pdo->beginTransaction();
            $stmt=$pdo->prepare("select co.counter_id from counter_offer co join offer o on o.offer_id=co.offer_id where co.offer_id=? and o.buyer_id=? and o.status='Countered' and co.status='Pending' order by co.counter_id desc limit 1 for update");
            $stmt->execute([$offerId,$me['user_id']]); $counterId=$stmt->fetchColumn();
            if(!$counterId){$pdo->rollBack();$errors[]='No pending counteroffer was found.';}
            else { $status=$action==='accept_counter'?'Accepted':'Rejected'; $u=$pdo->prepare('update counter_offer set status=? where counter_id=?');$u->execute([$status,$counterId]);$pdo->commit();redirect('offers.php?updated=1'); }
        } elseif($me['role']==='Seller' && in_array($action,['accept','reject','counter'],true)){
            $stmt=db()->prepare("select o.offer_id,p.price listing_price from offer o join product p on p.product_id=o.product_id where o.offer_id=? and p.seller_id=? and o.status='Pending' and p.status='Available'");$stmt->execute([$offerId,$me['user_id']]);$ownedOffer=$stmt->fetch();
            if(!$ownedOffer)$errors[]='That offer is no longer available.';
            elseif($action==='counter'){
                $amount=post_str('counter_price');
                if(!preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D',$amount)||(float)$amount<=0||(float)$amount>(float)$ownedOffer['listing_price']||mb_strlen(post_str('message'))>255)$errors[]='Enter a valid counteroffer, no more than the listing price, and a message under 255 characters.';
                else{ $pdo=db();$pdo->beginTransaction();$u=$pdo->prepare("update offer set status='Countered' where offer_id=? and status='Pending'");$u->execute([$offerId]);if($u->rowCount()){$i=$pdo->prepare('insert into counter_offer (offer_id,counter_price,message) values (?,?,?)');$i->execute([$offerId,$amount,post_str('message')?:null]);$pdo->commit();redirect('offers.php?updated=1');}$pdo->rollBack();$errors[]='Offer status changed. Refresh and try again.'; }
            }else{ $status=$action==='accept'?'Accepted':'Rejected';$u=db()->prepare('update offer set status=? where offer_id=? and status=\'Pending\'');$u->execute([$status,$offerId]);redirect('offers.php?updated=1'); }
        }
    }
}
if($me['role']==='Buyer'){
    $stmt=db()->prepare('select o.offer_id,o.offered_price,o.status,o.date_offered,p.product_name,p.product_id,co.counter_id,co.counter_price,co.status counter_status from offer o join product p on p.product_id=o.product_id left join counter_offer co on co.offer_id=o.offer_id where o.buyer_id=? order by o.offer_id desc,co.counter_id desc');
}else{
    $stmt=db()->prepare('select o.offer_id,o.offered_price,o.status,o.date_offered,p.product_name,p.product_id,p.price listing_price,u.full_name buyer from offer o join product p on p.product_id=o.product_id join user u on u.user_id=o.buyer_id where p.seller_id=? order by o.offer_id desc');
}
$stmt->execute([$me['user_id']]);$offers=$stmt->fetchAll();
$page_title='Offers – Halukay';require __DIR__.'/includes/header.php';
?>
<section class="sec"><h1><?= $me['role']==='Buyer'?'My offers':'Offers to my shop' ?></h1><?php if(isset($_GET['updated'])||isset($_GET['sent'])):?><div class="msg ok"><?=isset($_GET['sent'])?'Offer submitted.':'Offer updated.'?></div><?php endif;?>
<?php if($errors):?><div class="msg err"><ul><?php foreach($errors as $error):?><li><?=e($error)?></li><?php endforeach;?></ul></div><?php endif;?>
<?php if(!$offers):?><p class="empty">No offers yet.</p><?php else:?><div class="listing-list"><?php foreach($offers as $offer):?><article class="order-card"><div class="listing-row"><a href="<?=e(BASE_URL)?>product.php?id=<?=(int)$offer['product_id']?>"><b><?=e($offer['product_name'])?></b></a><span><?=e(peso($offer['offered_price']))?> · <?=e($offer['status'])?></span><?php if($me['role']==='Seller'):?><span>From <?=e($offer['buyer'])?></span><?php endif;?></div>
<?php if($me['role']==='Seller'&&$offer['status']==='Pending'):?><div class="product-actions"><?php foreach(['accept'=>'Accept','reject'=>'Reject'] as $a=>$label):?><form method="post"><?=csrf_field()?><input type="hidden" name="offer_id" value="<?=(int)$offer['offer_id']?>"><input type="hidden" name="action" value="<?=e($a)?>"><button class="btn btn-light" type="submit"><?=e($label)?></button></form><?php endforeach;?><form method="post" class="counter-form"><?=csrf_field()?><input type="hidden" name="offer_id" value="<?=(int)$offer['offer_id']?>"><input type="hidden" name="action" value="counter"><label>Counter ₱<input type="number" name="counter_price" min="0.01" max="<?=e($offer['listing_price'])?>" step="0.01" required></label><label class="counter-message">Message<input name="message" maxlength="255"></label><button class="btn" type="submit">Send counter</button></form></div><?php endif;?>
<?php if($me['role']==='Buyer'&&!empty($offer['counter_id'])):?><p>Seller counter: <?=e(peso($offer['counter_price']))?> · <?=e($offer['counter_status'])?></p><?php if($offer['counter_status']==='Pending'):?><div class="product-actions"><?php foreach(['accept_counter'=>'Accept counter','reject_counter'=>'Decline'] as $a=>$label):?><form method="post"><?=csrf_field()?><input type="hidden" name="offer_id" value="<?=(int)$offer['offer_id']?>"><input type="hidden" name="action" value="<?=e($a)?>"><button class="btn btn-light" type="submit"><?=e($label)?></button></form><?php endforeach;?></div><?php endif;?><?php endif;?>
</article><?php endforeach;?></div><?php endif;?></section>
<?php require __DIR__.'/includes/footer.php';?>
