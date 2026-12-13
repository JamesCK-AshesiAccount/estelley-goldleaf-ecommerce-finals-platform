<?php
// I used AI explanations and suggestions to help with this part: order management. Payment status and fulfilment are separate facts.
use App\Core\{Security,Money}; require __DIR__.'/header.php';
?>
<h1>Orders &amp; payments.</h1><p>Latest 100 matching orders. Review flags require reconciliation; they are not confirmed sales.</p>
<form method="get" action="/admin/orders" class="editor"><label for="status">Order status</label><select id="status" name="status">
<?php foreach ([''=>'All','awaiting_payment'=>'Awaiting payment','paid'=>'Paid','cancelled'=>'Cancelled','expired'=>'Expired'] as $value=>$label): ?><option value="<?= Security::escape($value) ?>" <?= $status===$value?'selected':'' ?>><?= Security::escape($label) ?></option><?php endforeach; ?>
</select><button type="submit">Filter orders</button></form>
<div class="table-wrap"><table><thead><tr><th>Reference</th><th>Order</th><th>Payment</th><th>Fulfilment</th><th>Total</th></tr></thead><tbody>
<?php foreach ($orders as $order): ?><tr><td><a href="/admin/order?<?= Security::escape(http_build_query(['reference'=>$order['reference']])) ?>"><?= Security::escape($order['reference']) ?></a></td><td><?= Security::escape(str_replace('_',' ',$order['status'])) ?></td><td><?= Security::escape($order['payment_state']??'No attempt') ?></td><td><?= Security::escape($order['fulfillment_status']) ?></td><td><?= Money::format((int)$order['total_minor']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if (!$orders): ?><p>No matching orders.</p><?php endif; ?>
</main></body></html>
