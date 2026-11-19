<?php
require_once __DIR__ . '/init.php';
$base = BASE_URL;
$page_title = $page_title ?? 'Halukay';

$me = current_user();
$isBuyer = $me && $me['role'] === 'Buyer';
$here = basename($_SERVER['SCRIPT_NAME'], '.php');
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
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<a class="skip" href="#main">Skip to main content</a>
<div class="pg">
<header class="bar">
    <a class="logo" href="<?= e($base) ?>index.php">Halukay</a>
    <form class="search" action="<?= e($base) ?>catalog.php" method="get" role="search">
        <input type="search" name="q" aria-label="Search listings" placeholder="Search listings">
    </form>
    <nav class="util" aria-label="Account">
        <?php if ($me): ?>
            <?php if ($me['role'] === 'Admin'): ?><a href="<?= e($base) ?>admin.php"<?= $cur($here === 'admin') ?>>Admin</a><?php endif; ?>
            <?php if ($me['role'] === 'Seller'): ?><a href="<?= e($base) ?>shop.php"<?= $cur($here === 'shop') ?>>My shop</a><?php endif; ?>
            <?php if (in_array($me['role'], ['Buyer', 'Seller'], true)): ?>
                <a href="<?= e($base) ?>orders.php"<?= $cur($here === 'orders') ?>>Orders</a>
                <a href="<?= e($base) ?>offers.php"<?= $cur($here === 'offers') ?>>Offers</a>
            <?php endif; ?>
            <?php if ($isBuyer): ?>
                <a href="<?= e($base) ?>wishlist.php"<?= $cur($here === 'wishlist') ?>>Wishlist (<?= $wishlistCount ?>)</a>
                <a href="<?= e($base) ?>cart.php" data-cart-link<?= $cur($here === 'cart') ?>>Cart (<?= $cartCount ?>)</a>
            <?php endif; ?>
            <a class="who" href="<?= e($base) ?>profile.php"<?= $cur($here === 'profile') ?>><?= e($me['full_name']) ?></a>
            <form class="inline" action="<?= e($base) ?>logout.php" method="post"><?= csrf_field() ?><button class="linkbtn" type="submit">Log out</button></form>
        <?php else: ?>
            <a href="<?= e($base) ?>login.php"<?= $cur($here === 'login') ?>>Log in</a>
            <a href="<?= e($base) ?>register.php"<?= $cur($here === 'register') ?>>Sign up</a>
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
