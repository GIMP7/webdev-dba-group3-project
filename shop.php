<?php
require_once __DIR__ . '/includes/init.php';
require_role(['Seller', 'Admin']);

$sellerId = (int) $_SESSION['user_id'];
$errors = [];
$editing = null;
$departments = ['Women', 'Men', 'Kids', 'Unisex'];
$conditions = ['New with tags', 'Like new', 'Good', 'Fair'];
$categories = db()->query('select category_id, category_name from category order by category_name')->fetchAll();
$editId = isset($_GET['edit']) && is_string($_GET['edit']) && ctype_digit($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId) {
    $stmt = db()->prepare("select * from product where product_id = ? and seller_id = ? and status = 'Available'");
    $stmt->execute([$editId, $sellerId]);
    $editing = $stmt->fetch();
}

function shop_upload_image($file)
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Each image must be 5 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) throw new RuntimeException('Upload a JPG, PNG, or WebP image.');
    $directory = __DIR__ . '/uploads/products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) throw new RuntimeException('Image storage is unavailable.');
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) throw new RuntimeException('Could not save the image.');
    return 'uploads/products/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_str('action');
    $id = ctype_digit(post_str('product_id')) ? (int) post_str('product_id') : 0;
    if (!csrf_valid()) $errors[] = 'Your session expired. Please try again.';
    elseif ($action === 'delete') {
        try {
            $stmt = db()->prepare("delete from product where product_id = ? and seller_id = ? and status = 'Available'");
            $stmt->execute([$id, $sellerId]);
            redirect('shop.php?deleted=1');
        } catch (PDOException $ex) { $errors[] = 'This listing cannot be removed because it is already part of an order.'; }
    } elseif ($action === 'save') {
        $name = post_str('product_name'); $description = post_str('description');
        $department = post_str('department'); $size = post_str('size'); $color = post_str('color');
        $condition = post_str('item_condition'); $priceText = post_str('price'); $minText = post_str('min_offer_price');
        $categoryId = post_str('category_id');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) $errors[] = 'Name must be 2 to 150 characters.';
        if (mb_strlen($description) > 500) $errors[] = 'Description must be 500 characters or fewer.';
        if (!in_array($department, $departments, true)) $errors[] = 'Choose a department.';
        if ($size === '' || mb_strlen($size) > 20) $errors[] = 'Enter a size (up to 20 characters).';
        if ($color === '' || mb_strlen($color) > 30) $errors[] = 'Enter a color (up to 30 characters).';
        if (!in_array($condition, $conditions, true)) $errors[] = 'Choose an item condition.';
        if (!is_numeric($priceText) || (float) $priceText <= 0 || (float) $priceText > 99999999.99) $errors[] = 'Enter a valid price greater than zero.';
        if ($minText !== '' && (!is_numeric($minText) || (float) $minText <= 0 || (is_numeric($priceText) && (float) $minText > (float) $priceText))) $errors[] = 'Minimum offer must be positive and no more than the listing price.';
        if (!ctype_digit($categoryId)) $errors[] = 'Choose a category.';
        if (!$errors) {
            $stmt = db()->prepare('select count(*) from category where category_id = ?'); $stmt->execute([(int) $categoryId]);
            if (!$stmt->fetchColumn()) $errors[] = 'Choose a valid category.';
        }
        if (!$errors) {
            try {
                if ($id) {
                    $stmt = db()->prepare("update product set category_id=?, product_name=?, description=?, department=?, size=?, color=?, item_condition=?, price=?, min_offer_price=?, allow_bargain=?, auto_markdown=? where product_id=? and seller_id=? and status='Available'");
                    $stmt->execute([(int)$categoryId,$name,$description ?: null,$department,$size,$color,$condition,$priceText,$minText ?: null,isset($_POST['allow_bargain']) ? 1 : 0,isset($_POST['auto_markdown']) ? 1 : 0,$id,$sellerId]);
                    if (!$stmt->rowCount() && !$editing) throw new RuntimeException('Listing not found or no longer editable.');
                    $productId = $id;
                } else {
                    $stmt = db()->prepare("insert into product (seller_id, category_id, product_name, description, department, size, color, item_condition, price, min_offer_price, allow_bargain, auto_markdown) values (?,?,?,?,?,?,?,?,?,?,?,?)");
                    $stmt->execute([$sellerId,(int)$categoryId,$name,$description ?: null,$department,$size,$color,$condition,$priceText,$minText ?: null,isset($_POST['allow_bargain']) ? 1 : 0,isset($_POST['auto_markdown']) ? 1 : 0]);
                    $productId = (int) db()->lastInsertId();
                }
                $image = shop_upload_image($_FILES['image'] ?? []);
                if ($image) { $stmt = db()->prepare('insert into product_image (product_id, img_url) values (?, ?)'); $stmt->execute([$productId, $image]); }
                redirect('shop.php?saved=1');
            } catch (Throwable $ex) { error_log('Listing save failed: ' . $ex->getMessage()); $errors[] = $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not save this listing. Check the image and try again.'; }
        }
    }
}

$stmt = db()->prepare("select pro.product_id, pro.product_name, pro.size, pro.item_condition, pro.price, pro.status, pro.auto_markdown, vpp.sale_price from product pro join v_product_pricing vpp on vpp.product_id=pro.product_id where pro.seller_id=? order by pro.product_id desc");
$stmt->execute([$sellerId]); $listings = $stmt->fetchAll();
$page_title = 'My shop – Halukay';
require __DIR__ . '/includes/header.php';
?>
<section class="sec">
    <div class="sh"><h1>My shop</h1><a href="<?= e(BASE_URL) ?>shop.php">New listing</a></div>
    <?php if (isset($_GET['saved'])): ?><div class="msg ok">Listing saved.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="msg ok">Listing removed.</div><?php endif; ?>
    <?php if ($errors): ?><div class="msg err" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <h2><?= $editing ? 'Edit listing' : 'Add a listing' ?></h2>
    <form class="listing-form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="product_id" value="<?= (int)($editing['product_id'] ?? 0) ?>">
        <label class="field">Name<input name="product_name" maxlength="150" required value="<?= e($editing['product_name'] ?? '') ?>"></label>
        <label class="field field-description">Description<textarea name="description" maxlength="500" rows="4"><?= e($editing['description'] ?? '') ?></textarea></label>
        <label class="field">Department<select name="department" required><?php foreach ($departments as $d): ?><option value="<?= e($d) ?>"<?= ($editing['department'] ?? '') === $d ? ' selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?></select></label>
        <label class="field">Category<select name="category_id" required><?php foreach ($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>"<?= (int)($editing['category_id'] ?? 0) === (int)$c['category_id'] ? ' selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label>
        <label class="field">Size<input name="size" maxlength="20" required value="<?= e($editing['size'] ?? '') ?>"></label>
        <label class="field">Color<input name="color" maxlength="30" required value="<?= e($editing['color'] ?? '') ?>"></label>
        <label class="field">Condition<select name="item_condition" required><?php foreach ($conditions as $c): ?><option value="<?= e($c) ?>"<?= ($editing['item_condition'] ?? '') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></label>
        <label class="field">Price (₱)<input type="number" name="price" min="0.01" step="0.01" required value="<?= e($editing['price'] ?? '') ?>"></label>
        <label class="field">Minimum offer (₱)<input type="number" name="min_offer_price" min="0.01" step="0.01" value="<?= e($editing['min_offer_price'] ?? '') ?>"></label>
        <label class="field">Product photo <span class="hint">JPG, PNG, or WebP, up to 5 MB</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
        <label class="check"><input type="checkbox" name="allow_bargain" value="1"<?= !empty($editing['allow_bargain']) ? ' checked' : '' ?>> Open to offers</label>
        <label class="check"><input type="checkbox" name="auto_markdown" value="1"<?= !empty($editing['auto_markdown']) ? ' checked' : '' ?>> Automatic markdown after 30 days</label>
        <button class="btn" type="submit">Save listing</button>
    </form>
    <h2>Your listings</h2>
    <?php if (!$listings): ?><p class="empty">You have no listings yet.</p><?php else: ?><div class="listing-list">
    <?php foreach ($listings as $listing): ?><div class="listing-row"><div><b><?= e($listing['product_name']) ?></b><span class="meta"> · <?= e($listing['size']) ?> · <?= e($listing['item_condition']) ?> · <?= e($listing['status']) ?> · <?= e(peso($listing['sale_price'])) ?></span><?php if ($listing['auto_markdown']): ?><span class="tag">Auto markdown</span><?php endif; ?></div>
        <?php if ($listing['status'] === 'Available'): ?><a href="<?= e(BASE_URL) ?>shop.php?edit=<?= (int)$listing['product_id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Remove this listing?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?= (int)$listing['product_id'] ?>"><button class="linkbtn" type="submit">Delete</button></form><?php endif; ?>
    </div><?php endforeach; ?></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
