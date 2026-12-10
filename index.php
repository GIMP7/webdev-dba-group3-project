<?php
$page_title = 'Halukay — Pre-loved clothing';
require __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/queries.php';

$new_arrivals = fetch_product_cards('', [], 'pro.arrival_date desc, pro.product_id desc', 8);
$price_drops = fetch_product_cards('vpp.sale_price < vpp.price', [], 'pro.arrival_date desc, pro.product_id desc', 4);
$hero_product = null;
foreach ($new_arrivals as $candidate) {
    if (!empty($candidate['img_url'])) {
        $hero_product = $candidate;
        break;
    }
}
$hero_image = $hero_product['img_url'] ?? 'uploads/ditsy floral midi dress.webp';
$hero_image_alt = $hero_product
    ? 'Featured find: ' . $hero_product['name']
    : 'Blue ditsy floral midi dress';
$departmentImages = [];
foreach (['Women', 'Men', 'Kids', 'Unisex'] as $department) {
    $featured = fetch_product_cards('pro.department = ?', [$department], 'pro.arrival_date desc, pro.product_id desc', 1);
    $departmentImages[$department] = $featured[0]['img_url'] ?? '';
}
?>
<section class="hero" aria-labelledby="hero-title">
    <div class="hero-copy">
        <h1 id="hero-title">Find your<br>next <em>forever</em><br>piece.</h1>
        <a class="shop-cta" href="<?= e(BASE_URL) ?>catalog.php">Shop all finds</a>
    </div>
    <div class="hero-art">
        <img class="hero-photo" src="<?= e(BASE_URL . ltrim($hero_image, '/')) ?>" alt="<?= e($hero_image_alt) ?>" width="832" height="1152" fetchpriority="high">
        <?php if ($hero_product): ?><a class="hero-feature" href="<?= e(BASE_URL) ?>product.php?id=<?= (int) $hero_product['product_id'] ?>"><span>JUST IN</span><b><?= e($hero_product['name']) ?></b><span><?= e(peso($hero_product['price'])) ?></span></a><?php endif; ?>
    </div>
</section>

<section class="department-section" aria-labelledby="departments-title">
    <div class="section-heading"><h2 id="departments-title">Shop by department</h2><a class="text-link" href="<?= e(BASE_URL) ?>catalog.php">Explore everything</a></div>
    <nav class="department-grid" aria-label="Shop by department">
        <?php foreach ([['Women', '01'], ['Men', '02'], ['Kids', '03'], ['Unisex', '04']] as [$department, $number]): ?>
            <a class="department-tile department-<?= strtolower($department) ?>" href="<?= e(BASE_URL) ?>catalog.php?department=<?= e($department) ?>"><?php if ($departmentImages[$department]): ?><img class="department-photo" src="<?= e(BASE_URL . ltrim($departmentImages[$department], '/')) ?>" alt="" loading="lazy"><?php endif; ?><span class="tile-number"><?= $number ?></span><span class="tile-name"><?= e($department) ?></span></a>
        <?php endforeach; ?>
    </nav>
</section>

<section class="collection-section" id="new-arrivals" aria-labelledby="arrivals-title">
    <div class="section-heading"><h2 id="arrivals-title">New arrivals</h2><a class="text-link" href="<?= e(BASE_URL) ?>catalog.php">Shop all</a></div>
    <?php if ($new_arrivals): ?><div class="grid product-grid"><?php foreach ($new_arrivals as $p) { include __DIR__ . '/includes/product_card.php'; } ?></div>
    <?php else: ?><div class="empty-collection"><p>No listings yet.</p><a class="text-link" href="<?= e(BASE_URL) ?>catalog.php">Browse the shop</a></div><?php endif; ?>
</section>

<?php if ($price_drops): ?>
<section class="price-drop-section" aria-labelledby="price-drops-title">
    <div class="section-heading"><h2 id="price-drops-title">Price drops</h2><a class="text-link" href="<?= e(BASE_URL) ?>catalog.php">Shop all</a></div>
    <div class="grid product-grid"><?php foreach ($price_drops as $p) { include __DIR__ . '/includes/product_card.php'; } ?></div>
</section>
<?php endif; ?>

<section class="seller-banner"><h2>Sell on Halukay</h2><?php if ($isSeller): ?><a class="shop-cta shop-cta-light" href="<?= e(BASE_URL) ?>shop.php">Manage your shop</a><?php else: ?><a class="shop-cta shop-cta-light" href="<?= e(BASE_URL) ?>register.php">Create a seller account</a><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
