<?php
// I used AI explanations and suggestions to help with this part: administrator order detail. Do not manually convert a review payment to paid.
use App\Core\{Security,Money}; require __DIR__.'/header.php';
$next=['unfulfilled'=>'processing','processing'=>'dispatched','dispatched'=>'delivered'][$order['fulfillment_status']]??null;
?>
<p><a href="/admin/orders">← Back to orders</a></p><h1>Order details.</h1>
<p>Reference: <?= Security::escape($order['reference']) ?></p>
<p><?= Security::escape($order['order_summary']??'Product purchase') ?></p>
<p>Order: <?= Security::escape($order['status']) ?> · Payment: <?= Security::escape($order['payment_state']??'No attempt') ?> · Fulfilment: <?= Security::escape($order['fulfillment_status']) ?></p>
<?php if ($order['is_demo']): ?><p class="notice">Demonstration order and fulfilment tracking. No real delivery is being arranged by this page.</p><?php endif; ?>
<?php if ($order['payment_state']==='review'): ?><p class="form-errors">Payment needs review. Do not dispatch this order or mark it paid manually. Resolve its reservation/payment discrepancy first.</p><?php endif; ?>
<h2>Items</h2><?php foreach ($items as $item): ?><p><?= Security::escape($item['product_name']) ?> · <?= Security::escape($item['sku']) ?> × <?= (int)$item['quantity'] ?> — <?= Money::format((int)$item['line_total_minor']) ?></p><?php endforeach; ?>
<p class="product-price">Total: <?= Money::format((int)$order['total_minor']) ?></p>
<h2>Delivery</h2><p><?= Security::escape($order['recipient_name']) ?> · <?= Security::escape($order['phone']) ?></p>
<p><?= Security::escape($order['address']) ?>, <?= Security::escape($order['city']) ?>, <?= Security::escape($order['region']) ?></p>
<?php if ($order['delivery_notes']): ?><p><?= Security::escape($order['delivery_notes']) ?></p><?php endif; ?>
<?php if ($next && $order['status']==='paid' && $order['payment_state']==='success' && ($order['kind']??'product')==='product'): ?>
<form action="/admin/orders/fulfill" method="post" class="editor"><input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>"><input type="hidden" name="reference" value="<?= Security::escape($order['reference']) ?>"><input type="hidden" name="expected" value="<?= Security::escape($order['fulfillment_status']) ?>"><input type="hidden" name="next" value="<?= Security::escape($next) ?>"><button type="submit">Move to <?= Security::escape($next) ?></button></form>
<?php endif; ?></main></body></html>
