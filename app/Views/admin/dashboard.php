<?php
// I used AI explanations and suggestions to help with this part: dashboard: verified test receipts only, with no invented sales.
use App\Core\{Security,Money}; require __DIR__.'/header.php';
?>
<h1>Sales dashboard.</h1>
<p class="notice">Test-mode reporting. These figures use demonstration orders and verified test payments; they are not real business revenue.</p>
<dl class="metrics">
<div><dt>Verified test sales, including delivery</dt><dd><?= Money::format((int)$metrics['revenue']) ?></dd></div>
<div><dt>Verified paid orders</dt><dd><?= (int)$metrics['paid_orders'] ?></dd></div>
<div><dt>Product sales</dt><dd><?= Money::format((int)$metrics['product_revenue']) ?></dd></div>
<div><dt>Care / quotation sales</dt><dd><?= Money::format((int)$metrics['care_revenue']) ?></dd></div>
<div><dt>Units sold</dt><dd><?= (int)$metrics['units'] ?></dd></div>
<div><dt>Awaiting payment</dt><dd><?= $metrics['awaiting'] ?></dd></div>
<div><dt>Payments needing review</dt><dd><?= $metrics['review'] ?></dd></div>
<div><dt>Active products with 5 or fewer available units</dt><dd><?= $metrics['low_stock'] ?></dd></div>
</dl>
<p><a href="/admin/product">Add a product →</a> · <a href="/admin/orders">Review orders →</a></p>
<h2>Items sold</h2>
<p>Top 100 products by verified test units sold. Item sales exclude delivery charges and use saved order prices. Names and SKUs reflect the current catalogue.</p>
<?php if (!$soldItems): ?><p>No items have verified test sales yet.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Units sold</th><th>Paid orders</th><th>Item sales</th><th>Latest sale</th></tr></thead><tbody>
<?php foreach ($soldItems as $item): ?><tr><td><a href="/admin/product?id=<?= (int)$item['product_id'] ?>"><?= Security::escape($item['product_name']) ?></a></td><td><?= Security::escape($item['sku']) ?></td><td><?= (int)$item['units_sold'] ?></td><td><?= (int)$item['paid_orders'] ?></td><td><?= Money::format((int)$item['sales_minor']) ?></td><td><?= Security::escape($item['last_sale']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<h2>Recent paid orders</h2>
<?php if (!$orders): ?><p>No paid orders yet.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Reference</th><th>Total</th><th>Payment</th></tr></thead><tbody>
<?php foreach (array_slice($orders,0,10) as $order): ?><tr><td><a href="/admin/order?<?= Security::escape(http_build_query(['reference'=>$order['reference']])) ?>"><?= Security::escape($order['reference']) ?></a></td><td><?= Money::format((int)$order['total_minor']) ?></td><td><?= Security::escape($order['payment_state']??'Not verified') ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</main></body></html>
