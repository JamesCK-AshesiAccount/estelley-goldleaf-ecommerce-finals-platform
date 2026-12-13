<?php
// I used AI to help me understand and draft this file, then copied, edited or reworked its suggestions as needed. My contribution notes are in docs/CONTRIBUTIONS.md.
 // Homepage product presentation; product details and checkout use the existing shop routes.
$productUrl='/product?'.http_build_query(['slug'=>$product['slug']]);
?>
<article class="home-equipment-item">
    <a class="home-equipment-photo" href="<?= \App\Core\Security::escape($productUrl) ?>" aria-label="View <?= \App\Core\Security::escape($product['name']) ?>">
        <?php if ($photoApproved): ?><img src="/product-image?id=<?= (int)$product['id'] ?>" loading="lazy" alt="<?= \App\Core\Security::escape($product['name']) ?>">
        <?php else: ?><span><svg viewBox="0 0 64 64" fill="none" stroke="currentColor" aria-hidden="true"><rect x="12" y="18" width="40" height="34" rx="4"/><path d="M24 18v-6h16v6M32 28v14M25 35h14"/></svg>Image coming soon</span><?php endif; ?>
    </a>
    <div class="home-equipment-details"><h3><a href="<?= \App\Core\Security::escape($productUrl) ?>"><?= \App\Core\Security::escape($product['name']) ?></a></h3><p class="home-equipment-price"><?= \App\Core\Money::format((int)$product['price_minor']) ?></p><a class="text-link" href="<?= \App\Core\Security::escape($productUrl) ?>">View product</a></div>
</article>
