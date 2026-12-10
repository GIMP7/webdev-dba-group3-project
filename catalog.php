<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/queries.php';

$department = isset($_GET['department']) && is_string($_GET['department']) ? trim($_GET['department']) : '';
$categoryId = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$size = isset($_GET['size']) && is_string($_GET['size']) ? trim($_GET['size']) : '';
$color = isset($_GET['color']) && is_string($_GET['color']) ? trim($_GET['color']) : '';
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$page = isset($_GET['page']) && is_string($_GET['page']) && ctype_digit($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = 24;
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'newest';
$sortOrders = ['newest' => 'pro.arrival_date desc, pro.product_id desc', 'price-low' => 'vpp.sale_price asc, pro.product_id desc', 'price-high' => 'vpp.sale_price desc, pro.product_id desc'];
if (!isset($sortOrders[$sort])) $sort = 'newest';
$departments = ['Women', 'Men', 'Kids', 'Unisex'];
$clauses = [];
$params = [];

if (in_array($department, $departments, true)) { $clauses[] = 'pro.department = ?'; $params[] = $department; }
if ($categoryId !== '' && ctype_digit($categoryId)) { $clauses[] = 'pro.category_id = ?'; $params[] = (int) $categoryId; }
if ($size !== '') { $clauses[] = 'lower(trim(pro.size)) = lower(trim(?))'; $params[] = $size; }
if ($color !== '') { $clauses[] = 'lower(trim(pro.color)) = lower(trim(?))'; $params[] = $color; }
if ($search !== '') { $clauses[] = '(pro.product_name like ? or pro.description like ? or lower(pro.color) like lower(?))'; array_push($params, '%' . $search . '%', '%' . $search . '%', '%' . $search . '%'); }
$where = implode(' and ', $clauses);
$countSql = "select count(*) from product pro join v_product_pricing vpp on vpp.product_id=pro.product_id where pro.status='Available'";
if ($where !== '') $countSql .= " and ($where)";
$countStmt = db()->prepare($countSql);
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page = min($page, $totalPages);
$products = fetch_product_cards($where, $params, $sortOrders[$sort], $perPage, ($page - 1) * $perPage);
$categories = db()->query('select category_id, category_name from category order by category_name')->fetchAll();
$sizes = db()->query("select min(trim(size)) label from product where status='Available' and trim(size)<>'' group by lower(trim(size)) order by min(lower(trim(size)))")->fetchAll(PDO::FETCH_COLUMN);
$colors = db()->query("select min(trim(color)) label from product where status='Available' and trim(color)<>'' group by lower(trim(color)) order by min(lower(trim(color)))")->fetchAll(PDO::FETCH_COLUMN);
$heading = in_array($department, $departments, true) ? $department : 'All items';
if ($categoryId !== '' && ctype_digit($categoryId)) { foreach ($categories as $c) if ((string)$c['category_id'] === $categoryId) $heading = $c['category_name']; }
$page_title = $heading . ' – Halukay';
require __DIR__ . '/includes/header.php';
?>
<section class="sec">
    <div class="catalog-heading"><h1><?= e($heading) ?></h1><span class="result-count"><?= number_format($totalItems) ?> <?= $totalItems === 1 ? 'item' : 'items' ?></span></div>
    <div class="catalog-layout">
    <form class="filters" method="get" action="<?= e(BASE_URL) ?>catalog.php">
        <label>Department <select name="department"><option value="">All</option><?php foreach ($departments as $d): ?><option value="<?= e($d) ?>"<?= $department === $d ? ' selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?></select></label>
        <label>Category <select name="category"><option value="">All</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['category_id'] ?>"<?= $categoryId === (string) $c['category_id'] ? ' selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label>
        <label>Size <select name="size"><option value="">All sizes</option><?php foreach ($sizes as $option): ?><option value="<?= e($option) ?>"<?= strcasecmp($size, $option) === 0 ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?></select></label>
        <label>Color <select name="color"><option value="">All colors</option><?php foreach ($colors as $option): ?><option value="<?= e($option) ?>"<?= strcasecmp($color, $option) === 0 ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?></select></label>
        <label>Sort by <select name="sort"><option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Newest</option><option value="price-low"<?= $sort === 'price-low' ? ' selected' : '' ?>>Price: low to high</option><option value="price-high"<?= $sort === 'price-high' ? ' selected' : '' ?>>Price: high to low</option></select></label>
        <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
        <div class="filter-actions"><button class="btn btn-sm" type="submit">Apply filters</button><a href="<?= e(BASE_URL) ?>catalog.php">Clear all</a></div>
    </form>
    <div class="catalog-results">
    <?php if ($products): ?><div class="grid"><?php foreach ($products as $p) { include __DIR__ . '/includes/product_card.php'; } ?></div>
        <?php if ($totalPages > 1): ?><nav class="pagination" aria-label="Catalog pages">
            <?php if ($page > 1): $query = http_build_query(array_filter(['department'=>$department, 'category'=>$categoryId, 'size'=>$size, 'color'=>$color, 'q'=>$search, 'sort'=>$sort, 'page'=>$page-1], fn($value) => $value !== '')); ?><a class="btn btn-light btn-sm" href="<?= e(BASE_URL . 'catalog.php?' . $query) ?>" rel="prev">Previous</a><?php endif; ?>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): $query = http_build_query(array_filter(['department'=>$department, 'category'=>$categoryId, 'size'=>$size, 'color'=>$color, 'q'=>$search, 'sort'=>$sort, 'page'=>$page+1], fn($value) => $value !== '')); ?><a class="btn btn-light btn-sm" href="<?= e(BASE_URL . 'catalog.php?' . $query) ?>" rel="next">Next</a><?php endif; ?>
        </nav><?php endif; ?>
    <?php else: ?><p class="empty">No listings match those filters.</p><?php endif; ?>
    </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
