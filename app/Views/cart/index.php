<?php
// I used AI explanations and suggestions to help with this part: cart view. Totals have already been calculated from database prices.
use App\Core\{Security, Money};
require dirname(__DIR__) . '/catalogue/header.php';
?>
<h1>Your shopping bag.</h1>
<p><a href="/shop">Continue shopping →</a></p>
<?php if ($message): ?><p class="<?= $message['error'] ? 'form-errors' : 'notice' ?>" role="<?= $message['error'] ? 'alert' : 'status' ?>"><?= Security::escape($message['text']) ?></p><?php endif; ?>
<?php if (!$cart['lines']): ?>
    <p>Your shopping bag is empty. Explore the shop to find an item.</p>
<?php else: ?>
    <?php if ($cart['has_issues']): ?><p class="form-errors" role="alert">Some items need attention. Update or remove them before checkout. The subtotal includes only products still listed.</p><?php endif; ?>
    <div class="cart-lines">
    <?php foreach ($cart['lines'] as $line): $product = $line['product']; ?>
        <article class="cart-line">
            <div>
                <h2><?php if ($product): ?><a href="/product?<?= Security::escape(http_build_query(['slug' => $product['slug']])) ?>"><?= Security::escape($product['name']) ?></a><?php else: ?>Unavailable item<?php endif; ?></h2>
                <?php if ($product): ?>
                    
                    <p><?= Money::format((int)$product['price_minor']) ?> each · <?= Money::format($line['line_total_minor']) ?> for <?= $line['quantity'] ?></p>
                <?php endif; ?>
                <?php if ($line['issue']): ?><p class="form-errors"><?= Security::escape($line['issue']) ?></p><?php endif; ?>
            </div>
            <div class="cart-actions">
                <?php if ($product && (int)$product['stock_quantity'] > 0): ?>
                <form action="/cart/update" method="post">
                    <input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
                    <input type="hidden" name="product_id" value="<?= $line['id'] ?>">
                    <label for="quantity-<?= $line['id'] ?>">Quantity</label>
                    <input id="quantity-<?= $line['id'] ?>" name="quantity" type="number" value="<?= $line['quantity'] ?>" min="1" max="<?= min(99, (int)$product['stock_quantity']) ?>" required>
                    <button type="submit">Update quantity</button>
                </form>
                <?php endif; ?>
                <form action="/cart/remove" method="post">
                    <input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
                    <input type="hidden" name="product_id" value="<?= $line['id'] ?>">
                    <button type="submit">Remove item</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
    <p class="product-price">Product subtotal: <?= Money::format($cart['subtotal_minor']) ?></p>
    <p>Delivery charges are not included. Adding items does not reserve stock.</p>
    <?php if (!$cart['has_issues']): ?><p><a href="/checkout">Continue to checkout →</a></p><?php endif; ?>
<?php endif; ?>
<?php require dirname(__DIR__).'/shared/footer.php'; ?>
