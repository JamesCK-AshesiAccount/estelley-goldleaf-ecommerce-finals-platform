<?php
// I used AI explanations and suggestions to help with this part: order page: use saved item prices, not today's catalogue price.
use App\Core\{Security, Money};
require dirname(__DIR__) . '/catalogue/header.php';
?>
<h1>Your order.</h1>
<p>Reference: <?= Security::escape($order['reference']) ?></p>
<p class="notice">Status: <?= Security::escape(str_replace('_', ' ', $order['status'])) ?>. A saved order does not confirm delivery.</p>
<?php $productOrder=($order['kind']??'product')==='product'; ?>
<?php if ($productOrder): ?><p>Fulfilment: <?= Security::escape($order['fulfillment_status']??'unfulfilled') ?></p><?php else: ?><p><?= Security::escape($order['order_summary']) ?></p><p><a href="/care/bookings">View your care request and booking status →</a></p><?php endif; ?>
<?php if ($paymentMessage): ?><p class="notice" role="status"><?= Security::escape($paymentMessage) ?></p><?php endif; ?>
<?php if ($payment && $payment['state'] === 'review'): ?><p class="form-errors">A test payment was received after the reservation became unavailable. Review is required; do not pay again.</p><?php endif; ?>
<?php foreach ($items as $item): ?><p><?= Security::escape($item['product_name']) ?> × <?= (int)$item['quantity'] ?> — <?= Money::format((int)$item['line_total_minor']) ?></p><?php endforeach; ?>
<p><?= $productOrder?'Products':'Care / quotation' ?>: <?= Money::format((int)$order['subtotal_minor']) ?></p>
<?php if ($productOrder): ?><p>Delivery: <?= Money::format((int)$order['delivery_fee_minor']) ?></p><?php endif; ?>
<p class="product-price">Total: <?= Money::format((int)$order['total_minor']) ?></p>
<h2><?= $productOrder?'Delivery details':'Arrangement contact and location' ?></h2>
<p><?= Security::escape($order['recipient_name']) ?> · <?= Security::escape($order['phone']) ?></p>
<p><?= Security::escape($order['address']) ?>, <?= Security::escape($order['city']) ?>, <?= Security::escape($order['region']) ?></p>
<?php if ($order['delivery_notes']): ?><p><?= Security::escape($order['delivery_notes']) ?></p><?php endif; ?>
<?php if ($order['status'] === 'awaiting_payment'): ?>
    <p>Reservation expires: <?= Security::escape(date('d M Y, g:i a', (int)$order['expires_at'])) ?> (Accra time).</p>
    <p>Paystack test mode only. Use test payment details rather than a real card.</p>
    <?php if (!$payment || ($payment['state'] === 'pending' && $payment['authorization_url'])): ?>
    <form action="/payments/start" method="post">
        <input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
        <input type="hidden" name="order_reference" value="<?= Security::escape($order['reference']) ?>">
        <button type="submit"><?= $payment ? 'Resume test payment' : 'Pay with Paystack (test)' ?></button>
    </form>
    <?php endif; ?>
    <form action="/order/cancel" method="post">
        <input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
        <input type="hidden" name="reference" value="<?= Security::escape($order['reference']) ?>">
        <button type="submit">Cancel unpaid order</button>
    </form>
<?php endif; ?>
<?php if ($payment): ?>
    <p>Payment reference: <?= Security::escape($payment['reference']) ?></p>
    <form action="/payments/verify" method="post">
        <input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
        <input type="hidden" name="payment_reference" value="<?= Security::escape($payment['reference']) ?>">
        <button type="submit">Verify test payment status</button>
    </form>
<?php endif; ?>
<p><a href="/orders">Your orders</a> · <a href="/shop">Continue shopping</a></p>
<?php require dirname(__DIR__).'/shared/footer.php'; ?>
