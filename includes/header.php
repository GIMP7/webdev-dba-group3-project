<?php $page_title = $page_title ?? 'Halukay'; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body><div class="pg">
<header class="bar"><a class="logo" href="index.php">Halukay</a>
<nav class="tabs" aria-label="Departments"><a href="#">Women</a><a href="#">Men</a><a href="#">Kids</a><a href="#">Unisex</a></nav>
<form class="search" action="#" method="get" role="search"><input class="srch" type="search" name="q" aria-label="Search" placeholder="Search jackets, denim, size M…"></form>
<nav class="util" aria-label="Account"><a href="#">Wishlist</a><a href="#">Log in</a><a href="#">Sign up</a><a href="#">Cart (0)</a></nav></header>
<nav class="chips" aria-label="Categories"><a href="#">Tops</a><a href="#">Jackets</a><a href="#">Bottoms</a><a href="#">Dresses</a><a href="#">Shoes</a><a href="#">Bags</a><a href="#">All categories</a></nav><main>
