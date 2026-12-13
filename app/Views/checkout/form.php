<?php
// I used AI explanations and suggestions to help with this part: delivery form. Names and addresses are always displayed as text.
use App\Core\{Security, Money};
use App\Services\CheckoutService;
require dirname(__DIR__) . '/catalogue/header.php';
?>
<h1>Checkout.</h1>
<p class="notice">Review your order before payment. The current delivery estimate is GHS 30; the commercial delivery charge is awaiting confirmation. Payment is completed separately through Paystack in test mode.</p>
<?php if ($errors): ?><div class="form-errors" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= Security::escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="product-detail">
<form action="/checkout" method="post">
    <input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
    <input type="hidden" name="checkout_key" value="<?= Security::escape($requestKey) ?>">
    <label for="recipient_name">Recipient name</label>
    <input id="recipient_name" name="recipient_name" autocomplete="shipping name" minlength="2" maxlength="100" required value="<?= Security::escape($old['recipient_name'] ?? $user['name']) ?>">
    <label for="phone">Delivery contact number</label>
    <input id="phone" name="phone" type="tel" autocomplete="shipping tel" maxlength="25" required value="<?= Security::escape($old['phone'] ?? '') ?>">
    <label for="address">Delivery address and landmark</label>
    <input id="address" name="address" autocomplete="shipping street-address" minlength="8" maxlength="300" required value="<?= Security::escape($old['address'] ?? '') ?>">
    <label for="city">Town or city</label>
    <input id="city" name="city" autocomplete="shipping address-level2" minlength="2" maxlength="100" required value="<?= Security::escape($old['city'] ?? '') ?>">
    <label for="region">Region</label>
    <select id="region" name="region"><option value="Greater Accra">Greater Accra</option></select>
    <label for="delivery_notes">Delivery instructions (optional)</label>
    <input id="delivery_notes" name="delivery_notes" maxlength="500" value="<?= Security::escape($old['delivery_notes'] ?? '') ?>">
    <p class="field-help">Do not include medical or other sensitive information.</p>
    <button type="submit">Review order and proceed to payment</button>
</form>
<section aria-label="Order summary">
    <h2>Your order summary</h2>
    <?php foreach ($quote['cart']['lines'] as $line): ?><p><?= Security::escape($line['product']['name']) ?> × <?= $line['quantity'] ?> — <?= Money::format($line['line_total_minor']) ?></p><?php endforeach; ?>
    <p>Products: <?= Money::format($quote['cart']['subtotal_minor']) ?></p>
    <p>Delivery: <?= Money::format(CheckoutService::DEMO_DELIVERY_FEE) ?></p>
    <p class="product-price">Total: <?= Money::format($quote['total_minor']) ?></p>
    <p>Stock will be reserved for 20 minutes after creating the order. An unpaid reservation can be cancelled or expire.</p>
    <a href="/cart">Edit your bag</a>
</section>
</div>
<?php require dirname(__DIR__).'/shared/footer.php'; ?>
