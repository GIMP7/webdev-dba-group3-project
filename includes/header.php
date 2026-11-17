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
</head>
<body><div class="pg">
<header class="bar">
<a class="logo" href="<?= e($base) ?>index.php">Halukay</a>
<nav class="tabs" aria-label="Departments"><a href="#">Women</a><a href="#">Men</a><a href="#">Kids</a><a href="#">Unisex</a></nav>
<form class="search" action="#" method="get" role="search"><input class="srch" type="search" name="q" aria-label="Search" placeholder="Search jackets, denim, size M…"></form>
<nav class="util" aria-label="Account"><a href="#">Wishlist</a>
<?php if ($me = current_user()) { ?><span class="who"><?= e($me['full_name']) ?></span><form class="inline" action="<?= e($base) ?>logout.php" method="post"><?= csrf_field() ?><button class="linkbtn" type="submit">Log out</button></form><?php } else { ?><a href="<?= e($base) ?>login.php">Log in</a><a href="<?= e($base) ?>register.php">Sign up</a><?php } ?>
<a href="#">Cart (0)</a></nav></header>
<nav class="chips" aria-label="Categories"><a href="#">Tops</a><a href="#">Jackets</a><a href="#">Bottoms</a><a href="#">Dresses</a><a href="#">Shoes</a><a href="#">Bags</a><a href="#">All categories</a></nav><main>

