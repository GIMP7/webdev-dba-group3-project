<?php
$page_title = 'Halukay – Pre-loved fashion from thrift sellers';
require __DIR__ . '/includes/header.php';
$new_arrivals = [
    ['name' => 'Denim trucker jacket', 'size' => 'M', 'condition' => 'Good', 'color' => 'Blue', 'shop' => 'Sample Shop A', 'price' => 450, 'offers' => false],
    ['name' => 'Corduroy straight pants', 'size' => 'L', 'condition' => 'Like new', 'color' => 'Brown', 'shop' => 'Sample Shop B', 'price' => 380, 'offers' => true],
    ['name' => 'Floral midi dress', 'size' => 'S', 'condition' => 'Good', 'color' => 'Green', 'shop' => 'Sample Shop A', 'price' => 520, 'offers' => false],
    ['name' => 'Knit cardigan', 'size' => 'Free size', 'condition' => 'Fair', 'color' => 'Cream', 'shop' => 'Sample Shop C', 'price' => 300, 'offers' => true],
];
?>
<section class="hero">
    <div>
        <div class="eyebrow">Pre-loved fashion from thrift sellers</div>
        <h1>One of a kind finds, at ukay prices.</h1>
        <p>Browse items from independent shops, make an offer, and check out by shop.</p>
        <a class="btn" href="#new-arrivals">Shop new arrivals</a>
    </div>
    <div class="ph" style="min-height:360px">[Hero photo: styled thrift outfit]</div>
</section>
<section class="sec" id="new-arrivals">
    <div class="sh"><h2>New arrivals</h2><a href="#">View all</a></div>
    <div class="grid"><?php foreach ($new_arrivals as $p) { include __DIR__ . '/includes/product_card.php'; } ?></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
