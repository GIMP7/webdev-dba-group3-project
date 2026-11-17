<?php /* Product card expects name, size, condition, color, shop, price, offers. */ ?>
<a class="card" href="#"><div class="ph">[Photo]</div>
<span><?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?></span>
<span class="meta"><?= htmlspecialchars($p['size'] . ' · ' . $p['condition'] . ' · ' . $p['color'] . ' · ' . $p['shop'], ENT_QUOTES, 'UTF-8') ?></span>
<span><b>₱<?= number_format($p['price']) ?></b></span>
<?php if (!empty($p['offers'])): ?><span class="tag">Open to offers</span><?php endif; ?></a>
