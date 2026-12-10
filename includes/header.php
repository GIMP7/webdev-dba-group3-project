<?php
require_once __DIR__ . '/init.php';
$base = BASE_URL;
$page_title = $page_title ?? 'Halukay';
$me = current_user();
$browseCategories = db()->query('select category_id, category_name from category order by category_name')->fetchAll();
$isBuyer = $me && in_array($me['role'], ['Buyer', 'Admin'], true);
$isSeller = $me && in_array($me['role'], ['Seller', 'Admin'], true);
$here = basename($_SERVER['SCRIPT_NAME'], '.php');
$cur = fn($on) => $on ? ' aria-current="page"' : '';

$wishlistCount = $cartCount = 0;
if ($isBuyer) {
    $countStmt = db()->prepare('select (select count(*) from wishlist where user_id = ?), (select count(*) from cart_item where user_id = ?)');
    $countStmt->execute([$me['user_id'], $me['user_id']]);
    [$wishlistCount, $cartCount] = array_map('intval', $countStmt->fetch(PDO::FETCH_NUM));
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Browse one-of-a-kind pre-loved clothing from local Halukay shops.">
<title><?= e($page_title) ?></title>
<link rel="preload" href="<?= e($base) ?>assets/fonts/manrope-latin.woff2" as="font" type="font/woff2" crossorigin>
<link href="<?= e($base) ?>assets/css/storefront.css" rel="stylesheet">
</head>
<body>
<a class="skip" href="#main">Skip to main content</a>
<div class="pg storefront">
<header class="bar">
    <a class="logo" href="<?= e($base) ?>index.php" aria-label="Halukay home">Halukay<span class="logo-period">.</span></a>
    <form class="search" action="<?= e($base) ?>catalog.php" method="get" role="search">
        <input type="search" name="q" aria-label="Search listings" placeholder="Search finds" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
    </form>
    <nav class="util" aria-label="Account and shopping">
        <a class="nav-browse" href="<?= e($base) ?>catalog.php"<?= $cur($here === 'catalog') ?>>Browse</a>
        <?php if ($me): ?>
            <div class="nav-views">
                <?php if ($isBuyer): ?>
                <div class="nav-view nav-view-buyer" role="group" aria-label="Buyer view">
                    <?php if ($me['role'] === 'Admin'): ?><span class="view-label">BUYER</span><?php endif; ?>
                    <a href="<?= e($base) ?>orders.php<?= $me['role'] === 'Admin' ? '?view=buyer' : '' ?>"<?= $cur($here === 'orders' && (!isset($_GET['view']) || $_GET['view'] === 'buyer')) ?>>Orders</a>
                    <a href="<?= e($base) ?>offers.php<?= $me['role'] === 'Admin' ? '?view=buyer' : '' ?>"<?= $cur($here === 'offers' && (!isset($_GET['view']) || $_GET['view'] === 'buyer')) ?>>Offers</a>
                    <a href="<?= e($base) ?>wishlist.php"<?= $cur($here === 'wishlist') ?>>Wishlist <span class="nav-count" data-wishlist-count><?= $wishlistCount ?></span></a>
                    <a href="<?= e($base) ?>cart.php" data-cart-link<?= $cur($here === 'cart') ?>>Cart <span class="nav-count" data-cart-count><?= $cartCount ?></span></a>
                </div>
                <?php endif; ?>
                <?php if ($isSeller): ?>
                <div class="nav-view nav-view-seller" role="group" aria-label="Seller view">
                    <?php if ($me['role'] === 'Admin'): ?><span class="view-label">SELLER</span><?php endif; ?>
                    <a href="<?= e($base) ?>shop.php"<?= $cur($here === 'shop') ?>>My shop</a>
                    <a href="<?= e($base) ?>orders.php<?= $me['role'] === 'Admin' ? '?view=seller' : '' ?>"<?= $cur($here === 'orders' && (($_GET['view'] ?? 'seller') === 'seller')) ?>>Orders</a>
                    <a href="<?= e($base) ?>offers.php<?= $me['role'] === 'Admin' ? '?view=seller' : '' ?>"<?= $cur($here === 'offers' && (($_GET['view'] ?? 'seller') === 'seller')) ?>>Offers</a>
                    <?php if ($me['role'] === 'Admin'): ?><a href="<?= e($base) ?>admin.php"<?= $cur($here === 'admin') ?>>Admin</a><?php endif; ?>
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
<div class="color-stripe" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
<nav class="browse-nav" aria-label="Shop by department and category">
    <?php foreach (['Women', 'Men', 'Kids', 'Unisex'] as $department): ?><a href="<?= e($base) ?>catalog.php?department=<?= e($department) ?>"><?= e($department) ?></a><?php endforeach; ?>
    <span class="browse-nav-divider" aria-hidden="true"></span>
    <?php foreach ($browseCategories as $category): ?><a href="<?= e($base) ?>catalog.php?category=<?= (int) $category['category_id'] ?>"><?= e($category['category_name']) ?></a><?php endforeach; ?>
</nav>
<?php if (!$me && in_array($here, ['index', 'catalog', 'product'], true)): ?>
<div class="guest-banner"><span>You’re browsing as a guest. Sign in to add to cart, save items and make offers.</span><span><a href="<?= e($base) ?>login.php">Sign in</a> · <a href="<?= e($base) ?>register.php">Create account</a></span></div>
<?php endif; ?>
<main id="main">
<div class="sr-only" data-action-status aria-live="polite"></div>
