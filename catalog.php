<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/queries.php';

$department = isset($_GET['department']) && is_string($_GET['department']) ? trim($_GET['department']) : '';
$categoryId = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$size = isset($_GET['size']) && is_string($_GET['size']) ? trim($_GET['size']) : '';
$color = isset($_GET['color']) && is_string($_GET['color']) ? trim($_GET['color']) : '';
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'newest';
$sortOrders = ['newest' => 'pro.arrival_date desc, pro.product_id desc', 'price-low' => 'vpp.sale_price asc, pro.product_id desc', 'price-high' => 'vpp.sale_price desc, pro.product_id desc'];
if (!isset($sortOrders[$sort])) $sort = 'newest';
$departments = ['Women', 'Men', 'Kids', 'Unisex'];
$clauses = [];
$params = [];

if (in_array($department, $departments, true)) { $clauses[] = 'pro.department = ?'; $params[] = $department; }
if ($categoryId !== '' && ctype_digit($categoryId)) { $clauses[] = 'pro.category_id = ?'; $params[] = (int) $categoryId; }
if ($size !== '') { $clauses[] = 'lower(pro.size) = lower(?)'; $params[] = $size; }
if ($color !== '') { $clauses[] = 'lower(pro.color) like lower(?)'; $params[] = '%' . $color . '%'; }
if ($search !== '') { $clauses[] = '(pro.product_name like ? or pro.description like ? or lower(pro.color) like lower(?))'; array_push($params, '%' . $search . '%', '%' . $search . '%', '%' . $search . '%'); }
$where = implode(' and ', $clauses);
$products = fetch_product_cards($where, $params, $sortOrders[$sort], 101);
$hasMore = count($products) > 100;
if ($hasMore) array_pop($products);
$categories = db()->query('select category_id, category_name from category order by category_name')->fetchAll();
$heading = in_array($department, $departments, true) ? $department : 'All items';
if ($categoryId !== '' && ctype_digit($categoryId)) { foreach ($categories as $c) if ((string)$c['category_id'] === $categoryId) $heading = $c['category_name']; }
$page_title = $heading . ' – Halukay';
require __DIR__ . '/includes/header.php';
?>
<section class="sec">
    <div class="catalog-heading"><h1><?= e($heading) ?></h1><span class="result-count"><?= count($products) ?><?= $hasMore ? '+' : '' ?> <?= count($products) === 1 ? 'item' : 'items' ?></span></div>
    <div class="catalog-layout">
    <form class="filters" method="get" action="<?= e(BASE_URL) ?>catalog.php">
        <label>Department <select name="department"><option value="">All</option><?php foreach ($departments as $d): ?><option value="<?= e($d) ?>"<?= $department === $d ? ' selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?></select></label>
        <label>Category <select name="category"><option value="">All</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['category_id'] ?>"<?= $categoryId === (string) $c['category_id'] ? ' selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label>
        <label>Size <input name="size" value="<?= e($size) ?>" maxlength="20"></label>
        <label>Color <input name="color" value="<?= e($color) ?>" maxlength="30"></label>
        <label>Sort by <select name="sort"><option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Newest</option><option value="price-low"<?= $sort === 'price-low' ? ' selected' : '' ?>>Price: low to high</option><option value="price-high"<?= $sort === 'price-high' ? ' selected' : '' ?>>Price: high to low</option></select></label>
        <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
        <div class="filter-actions"><button class="btn btn-sm" type="submit">Apply filters</button><a href="<?= e(BASE_URL) ?>catalog.php">Clear all</a></div>
    </form>
    <div class="catalog-results">
    <?php if ($products): ?><div class="grid"><?php foreach ($products as $p) { include __DIR__ . '/includes/product_card.php'; } ?></div><?php if ($hasMore): ?><p class="msg">Showing the first 100 matches. Add filters to narrow this department.</p><?php endif; ?>
    <?php else: ?><p class="empty">No listings match those filters.</p><?php endif; ?>
    </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
