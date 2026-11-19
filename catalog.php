<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/queries.php';

$department = isset($_GET['department']) && is_string($_GET['department']) ? trim($_GET['department']) : '';
$categoryId = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$size = isset($_GET['size']) && is_string($_GET['size']) ? trim($_GET['size']) : '';
$color = isset($_GET['color']) && is_string($_GET['color']) ? trim($_GET['color']) : '';
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$departments = ['Women', 'Men', 'Kids', 'Unisex'];
$clauses = [];
$params = [];

if (in_array($department, $departments, true)) { $clauses[] = 'pro.department = ?'; $params[] = $department; }
if ($categoryId !== '' && ctype_digit($categoryId)) { $clauses[] = 'pro.category_id = ?'; $params[] = (int) $categoryId; }
if ($size !== '') { $clauses[] = 'pro.size = ?'; $params[] = $size; }
if ($color !== '') { $clauses[] = 'pro.color like ?'; $params[] = '%' . $color . '%'; }
if ($search !== '') { $clauses[] = '(pro.product_name like ? or pro.description like ? or pro.color like ?)'; array_push($params, '%' . $search . '%', '%' . $search . '%', '%' . $search . '%'); }
$where = implode(' and ', $clauses);
$products = fetch_product_cards($where, $params, 'pro.arrival_date desc, pro.product_id desc', 100);
$categories = db()->query('select category_id, category_name from category order by category_name')->fetchAll();
$page_title = 'Shop pre-loved fashion – Halukay';
require __DIR__ . '/includes/header.php';
?>
<section class="sec">
    <div class="catalog-heading"><h1><?= in_array($department, $departments, true) ? e($department) : 'All items' ?></h1><span class="result-count"><?= count($products) ?> <?= count($products) === 1 ? 'item' : 'items' ?></span></div>
    <form class="filters" method="get" action="<?= e(BASE_URL) ?>catalog.php">
        <label>Department <select name="department"><option value="">All</option><?php foreach ($departments as $d): ?><option value="<?= e($d) ?>"<?= $department === $d ? ' selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?></select></label>
        <label>Category <select name="category"><option value="">All</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['category_id'] ?>"<?= $categoryId === (string) $c['category_id'] ? ' selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label>
        <label>Size <input name="size" value="<?= e($size) ?>" maxlength="20"></label>
        <label>Color <input name="color" value="<?= e($color) ?>" maxlength="30"></label>
        <label>Search <input name="q" value="<?= e($search) ?>" maxlength="100"></label>
        <div class="filter-actions"><button class="btn btn-sm" type="submit">Apply filters</button><a href="<?= e(BASE_URL) ?>catalog.php">Clear all</a></div>
    </form>
    <?php if ($products): ?><div class="grid"><?php foreach ($products as $p) { include __DIR__ . '/includes/product_card.php'; } ?></div>
    <?php else: ?><p class="empty">No listings match those filters.</p><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
