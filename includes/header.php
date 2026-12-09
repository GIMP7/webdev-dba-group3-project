<?php
require_once __DIR__ . '/init.php';
$base = BASE_URL;
$page_title = $page_title ?? 'Halukay';

$me = current_user();
$isBuyer = $me && in_array($me['role'], ['Buyer', 'Admin'], true);
$isSeller = $me && in_array($me['role'], ['Seller', 'Admin'], true);
$here = basename($_SERVER['SCRIPT_NAME'], '.php');
$isHome = $here === 'index';
$dept = isset($_GET['department']) && is_string($_GET['department']) ? $_GET['department'] : '';
$cat = isset($_GET['category']) && is_string($_GET['category']) ? $_GET['category'] : '';
$cur = fn($on) => $on ? ' aria-current="page"' : '';   // marks the link for the page you are on

$wishlistCount = $cartCount = 0;
if ($isBuyer) {
    $countStmt = db()->prepare('select (select count(*) from wishlist where user_id = ?), (select count(*) from cart_item where user_id = ?)');
    $countStmt->execute([$me['user_id'], $me['user_id']]);
    [$wishlistCount, $cartCount] = array_map('intval', $countStmt->fetch(PDO::FETCH_NUM));
}
$chips = db()->query('select category_id, category_name from category order by category_id limit 8')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/storefront.css" rel="stylesheet">
</head>
<body>
<a class="skip" href="#main">Skip to main content</a>
<div class="pg storefront">
<header class="bar">
    <a class="logo" href="<?= e($base) ?>index.php" aria-label="Halukay home">HALUKAY<span class="logo-period">.</span></a>
    <form class="search" action="<?= e($base) ?>catalog.php" method="get" role="search">
        <input type="search" name="q" aria-label="Search listings" placeholder="Search listings" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
    </form>
    <nav class="util" aria-label="Account and shopping">
        <?php if ($me): ?>
            <div class="nav-views">
                <?php if ($isBuyer): ?>
                <div class="nav-view nav-view-buyer" role="group" aria-label="Buyer view">
                    <?php if ($me['role'] === 'Admin'): ?><span class="view-label">BUYER</span><?php endif; ?>
                    <a href="<?= e($base) ?>orders.php<?= $me['role'] === 'Admin' ? '?view=buyer' : '' ?>"<?= $cur($here === 'orders' && (!isset($_GET['view']) || $_GET['view'] === 'buyer')) ?>>Orders</a>
                    <a href="<?= e($base) ?>offers.php<?= $me['role'] === 'Admin' ? '?view=buyer' : '' ?>"<?= $cur($here === 'offers' && (!isset($_GET['view']) || $_GET['view'] === 'buyer')) ?>>Offers</a>
                    <a href="<?= e($base) ?>wishlist.php"<?= $cur($here === 'wishlist') ?>>Wishlist <span class="nav-count"><?= $wishlistCount ?></span></a>
                    <a href="<?= e($base) ?>cart.php" data-cart-link<?= $cur($here === 'cart') ?>>Cart <span class="nav-count" data-cart-count><?= $cartCount ?></span></a>
                </div>
                <?php endif; ?>
                <?php if ($isSeller): ?>
                <div class="nav-view nav-view-seller" role="group" aria-label="Seller view">
                    <?php if ($me['role'] === 'Admin'): ?><span class="view-label">SELLER</span><?php endif; ?>
                    <a href="<?= e($base) ?>shop.php"<?= $cur($here === 'shop') ?>>My shop</a>
                    <a href="<?= e($base) ?>orders.php<?= $me['role'] === 'Admin' ? '?view=seller' : '' ?>"<?= $cur($here === 'orders' && (($_GET['view'] ?? 'seller') === 'seller')) ?>>Orders</a>
                    <a href="<?= e($base) ?>offers.php<?= $me['role'] === 'Admin' ? '?view=seller' : '' ?>"<?= $cur($here === 'offers' && (($_GET['view'] ?? 'seller') === 'seller')) ?>>Offers</a>
                </div>
                <?php endif; ?>
            </div>
            <div class="account-actions">
                <a class="who" href="<?= e($base) ?>profile.php"<?= $cur($here === 'profile') ?>><?= e($me['full_name']) ?></a>
                <form class="inline" action="<?= e($base) ?>logout.php" method="post"><?= csrf_field() ?><button class="linkbtn" type="submit">Log out</button></form>
            </div>
        <?php else: ?>
            <a href="<?= e($base) ?>wishlist.php">Wishlist</a>
            <a href="<?= e($base) ?>cart.php">Cart</a>
            <a href="<?= e($base) ?>login.php"<?= $cur($here === 'login') ?>>Sign in</a>
        <?php endif; ?>
    </nav>
</header>
<nav class="subnav" aria-label="Browse">
    <?php foreach (['Women', 'Men', 'Kids', 'Unisex'] as $d): ?>
        <a href="<?= e($base) ?>catalog.php?department=<?= e($d) ?>"<?= $cur($here === 'catalog' && $dept === $d) ?>><?= e($d) ?></a>
    <?php endforeach; ?>
    <span class="sep" aria-hidden="true"></span>
    <?php foreach ($chips as $c): ?>
        <a href="<?= e($base) ?>catalog.php?category=<?= (int) $c['category_id'] ?>"<?= $cur($here === 'catalog' && $cat === (string) $c['category_id']) ?>><?= e($c['category_name']) ?></a>
    <?php endforeach; ?>
    <a href="<?= e($base) ?>catalog.php"<?= $cur($here === 'catalog' && $dept === '' && $cat === '') ?>>All items</a>
</nav>
<main id="main">
