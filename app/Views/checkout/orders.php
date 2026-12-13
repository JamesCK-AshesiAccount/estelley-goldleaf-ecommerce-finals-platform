<?php
// I used AI explanations and suggestions to help with this part: customer order list. The model filters by the authenticated customer.
use App\Core\{Security, Money};
require dirname(__DIR__) . '/catalogue/header.php';
?>
<h1>Your orders.</h1>
<?php if (!$orders): ?><p>You have not placed an order yet.</p><?php else: ?>
<p>Your latest 50 orders are shown below.</p>
<?php foreach ($orders as $order): ?>
<article class="cart-line">
    <p><a href="/order?<?= Security::escape(http_build_query(['reference' => $order['reference']])) ?>"><?= Security::escape($order['reference']) ?></a></p>
    <p><?= Security::escape(str_replace('_', ' ', $order['status'])) ?></p>
    <p><?= Money::format((int)$order['total_minor']) ?></p>
</article>
<?php endforeach; endif; ?>
<p><a href="/shop">Explore the shop →</a></p>
<?php require dirname(__DIR__).'/shared/footer.php'; ?>
