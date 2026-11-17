<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Admin']);
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!csrf_valid())$errors[]='Your session expired. Please try again.';
    else{
        $action=post_str('action');
        try{
            if($action==='category_add'){$name=post_str('category_name');if($name===''||mb_strlen($name)>50)$errors[]='Category name must be 1 to 50 characters.';else{$stmt=db()->prepare('insert into category (category_name) values (?)');$stmt->execute([$name]);redirect('admin.php?updated=1');}}
            elseif($action==='category_delete'){$id=ctype_digit(post_str('category_id'))?(int)post_str('category_id'):0;$stmt=db()->prepare('delete from category where category_id=?');$stmt->execute([$id]);redirect('admin.php?updated=1');}
            elseif($action==='listing_delete'){$id=ctype_digit(post_str('product_id'))?(int)post_str('product_id'):0;$stmt=db()->prepare("delete from product where product_id=? and status='Available'");$stmt->execute([$id]);if(!$stmt->rowCount())$errors[]='Only available listings can be removed.';else redirect('admin.php?updated=1');}
            elseif($action==='user_role'){$id=ctype_digit(post_str('user_id'))?(int)post_str('user_id'):0;$role=post_str('role');if($id===(int)$_SESSION['user_id']||!in_array($role,['Buyer','Seller'],true))$errors[]='Choose a valid role for another non-admin account.';else{$stmt=db()->prepare("update user set role=? where user_id=? and role in ('Buyer','Seller')");$stmt->execute([$role,$id]);redirect('admin.php?updated=1');}}
        }catch(PDOException $ex){if($ex->getCode()==='23000')$errors[]='That category already exists or is used by a listing.';else{error_log('Admin update failed: '.$ex->getMessage());$errors[]='Could not apply the change.';}}
    }
}
$users=db()->query("select user_id,full_name,email,role,created_at from user order by user_id desc")->fetchAll();
$products=db()->query("select p.product_id,p.product_name,p.status,u.full_name seller from product p join user u on u.user_id=p.seller_id order by p.product_id desc limit 100")->fetchAll();
$categories=db()->query('select c.category_id,c.category_name,count(p.product_id) product_count from category c left join product p on p.category_id=c.category_id group by c.category_id,c.category_name order by c.category_name')->fetchAll();
$page_title='Admin – Halukay';require __DIR__.'/includes/header.php';
?>
<section class="sec"><h1>Admin tools</h1><?php if(isset($_GET['updated'])):?><div class="msg ok">Change saved.</div><?php endif;?><?php if($errors):?><div class="msg err"><ul><?php foreach($errors as $error):?><li><?=e($error)?></li><?php endforeach;?></ul></div><?php endif;?>
<h2>Users</h2><div class="listing-list"><?php foreach($users as $user):?><div class="listing-row"><span><b><?=e($user['full_name'])?></b><span class="meta"> · <?=e($user['email'])?> · <?=e($user['role'])?></span></span><?php if($user['role']!=='Admin'&&(int)$user['user_id']!==(int)$_SESSION['user_id']):?><form method="post" class="role-form"><?=csrf_field()?><input type="hidden" name="action" value="user_role"><input type="hidden" name="user_id" value="<?=(int)$user['user_id']?>"><select name="role"><option value="Buyer"<?=$user['role']==='Buyer'?' selected':''?>>Buyer</option><option value="Seller"<?=$user['role']==='Seller'?' selected':''?>>Seller</option></select><button class="linkbtn" type="submit">Save role</button></form><?php endif;?></div><?php endforeach;?></div>
<h2>Listings</h2><div class="listing-list"><?php foreach($products as $p):?><div class="listing-row"><span><b><?=e($p['product_name'])?></b><span class="meta"> · <?=e($p['seller'])?> · <?=e($p['status'])?></span></span><?php if($p['status']==='Available'):?><form method="post" onsubmit="return confirm('Remove this listing?')"><?=csrf_field()?><input type="hidden" name="action" value="listing_delete"><input type="hidden" name="product_id" value="<?=(int)$p['product_id']?>"><button class="linkbtn" type="submit">Remove</button></form><?php endif;?></div><?php endforeach;?></div>
<h2>Categories</h2><form class="category-add" method="post"><?=csrf_field()?><input type="hidden" name="action" value="category_add"><input name="category_name" maxlength="50" required placeholder="New category"><button class="btn" type="submit">Add</button></form><div class="listing-list"><?php foreach($categories as $category):?><div class="listing-row"><span><?=e($category['category_name'])?> <span class="meta">(<?=$category['product_count']?> listings)</span></span><?php if(!(int)$category['product_count']):?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="category_delete"><input type="hidden" name="category_id" value="<?=(int)$category['category_id']?>"><button class="linkbtn" type="submit">Delete</button></form><?php endif;?></div><?php endforeach;?></div>
</section><?php require __DIR__.'/includes/footer.php';?>
