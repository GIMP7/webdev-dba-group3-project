<?php
require_once __DIR__ . '/init.php';
$base = BASE_URL;
$page_title = $page_title ?? 'Halukay';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/style.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/auth.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/home.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/catalog.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/seller.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/cart.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/checkout.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/orders.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/offers.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/reviews.css" rel="stylesheet">
<link href="<?= e($base) ?>assets/css/admin.css" rel="stylesheet">
</head>
<body><div class="pg">
<header class="bar"><a class="logo" href="<?= e($base) ?>index.php">Halukay</a>
<nav class="tabs" aria-label="Departments"><a href="<?= e($base) ?>catalog.php?department=Women">Women</a><a href="<?= e($base) ?>catalog.php?department=Men">Men</a><a href="<?= e($base) ?>catalog.php?department=Kids">Kids</a><a href="<?= e($base) ?>catalog.php?department=Unisex">Unisex</a></nav>
<form class="search" action="<?= e($base) ?>catalog.php" method="get" role="search"><input class="srch" type="search" name="q" aria-label="Search" placeholder="Search jackets, denim, size M…"></form>
<nav class="util" aria-label="Account"><?php if (current_user() && current_user()['role'] === 'Buyer') { $countStmt = db()->prepare('select count(*) from wishlist where user_id=?'); $countStmt->execute([$_SESSION['user_id']]); $wishlistCount=(int)$countStmt->fetchColumn(); $countStmt = db()->prepare('select count(*) from cart_item where user_id=?'); $countStmt->execute([$_SESSION['user_id']]); $cartCount=(int)$countStmt->fetchColumn(); ?><a href="<?= e($base) ?>wishlist.php">Wishlist (<?= $wishlistCount ?>)</a><?php } else { ?><a href="<?= e($base) ?>login.php">Wishlist</a><?php } ?><?php if ($me = current_user()) { ?><?php if ($me['role'] === 'Admin') { ?><a href="<?= e($base) ?>admin.php">Admin</a><?php } ?><?php if ($me['role'] === 'Seller') { ?><a href="<?= e($base) ?>shop.php">My shop</a><?php } ?><?php if (in_array($me['role'], ['Buyer','Seller'], true)) { ?><a href="<?= e($base) ?>orders.php">Orders</a><a href="<?= e($base) ?>offers.php">Offers</a><?php } ?><span class="who"><?= e($me['full_name']) ?></span><form class="inline" action="<?= e($base) ?>logout.php" method="post"><?= csrf_field() ?><button class="linkbtn" type="submit">Log out</button></form><?php } else { ?><a href="<?= e($base) ?>login.php">Log in</a><a href="<?= e($base) ?>register.php">Sign up</a><?php } ?><?php if (current_user() && current_user()['role'] === 'Buyer') { ?><a href="<?= e($base) ?>cart.php" data-cart-link>Cart (<?= $cartCount ?>)</a><?php } else { ?><a href="<?= e($base) ?>login.php">Cart</a><?php } ?></nav></header>
<nav class="chips" aria-label="Categories"><a href="<?= e($base) ?>catalog.php?category=1">Tops</a><a href="<?= e($base) ?>catalog.php?category=2">Jackets</a><a href="<?= e($base) ?>catalog.php?category=3">Bottoms</a><a href="<?= e($base) ?>catalog.php?category=4">Dresses</a><a href="<?= e($base) ?>catalog.php?category=5">Shoes</a><a href="<?= e($base) ?>catalog.php?category=6">Bags</a><a href="<?= e($base) ?>catalog.php">All categories</a></nav><main>
