<?php
// I used AI explanations and suggestions to help with this part: product detail view. Product descriptions are plain text, not trusted HTML.
use App\Core\{Security, Money};
require __DIR__ . '/header.php';
?>
<p><a href="/shop">← Back to shop</a></p>
<div class="product-detail">
    <?php if ($product['image_filename']??null): ?><img class="catalogue-product-photo detail-image" src="/product-image?id=<?= (int)$product['id'] ?>" alt="<?= Security::escape($product['name']) ?>"><?php else: ?><div class="product-placeholder detail-image" aria-hidden="true">Image to be confirmed</div><?php endif; ?>
    <section>
        <p class="eyebrow"><?= Security::escape($product['category_name']) ?></p>
        <h1><?= Security::escape($product['name']) ?></h1>
        
        <p class="product-price"><?= Money::format((int)$product['price_minor']) ?></p>
        <p class="product-description"><?= Security::escape($product['is_demo'] ? 'Product specifications and package contents will be confirmed before commercial availability.' : $product['description']) ?></p>
        <p><?= (int)$product['stock_quantity'] > 0 ? 'Available' : 'Out of stock' ?></p>
        <?php if (!$product['is_demo']): ?><p class="field-help">Product code: <?= Security::escape($product['sku']) ?></p><?php endif; ?>
        <?php if ((int)$product['stock_quantity'] > 0): ?>
        <form action="/cart/add" method="post">
            <input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <label for="quantity">Quantity</label>
            <input id="quantity" name="quantity" type="number" min="1" max="<?= min(99, (int)$product['stock_quantity']) ?>" value="1" required>
            <button type="submit">Add to Bag</button>
        </form>
        <?php endif; ?>
        <p>Planned initial coverage: Greater Accra. Delivery arrangements will be confirmed before launch.</p>
        <details><summary>Product information</summary><p>Review the product details above. Confirm actual specifications, package contents and suitability before a commercial purchase.</p></details>
        <details><summary>Delivery, warranty and returns</summary><p>Checkout shows the delivery fee before payment. Actual delivery times, warranty and returns conditions are not established yet.</p><a href="/policies#delivery">Read delivery and returns information</a></details>
    </section>
</div>
<?php require dirname(__DIR__).'/shared/footer.php'; ?>
