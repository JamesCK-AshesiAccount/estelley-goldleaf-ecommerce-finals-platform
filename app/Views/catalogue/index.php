<?php
// I used AI explanations and suggestions to help with this part: catalogue form and product grid. Escape values as they enter HTML.
use App\Core\{Security, Money};
use App\Services\CatalogueFilters;
require __DIR__ . '/header.php';
?>
<p class="eyebrow">Thoughtfully selected essentials</p>
<h1>Care for everyday living.</h1>
<p>Explore medical equipment, healthcare supplies and selected merchandise.</p>

<div class="shop-layout">
<aside class="filters" aria-label="Product filters">
    <h2>Find what you need</h2>
    <?php if ($errors): ?><div class="form-errors" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= Security::escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form action="/shop" method="get">
        <label for="q">Search products</label>
        <input id="q" name="q" type="search" maxlength="100" value="<?= Security::escape($filters->query) ?>" placeholder="Try thermometer">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?><option value="<?= Security::escape($category['slug']) ?>" <?= $filters->category === $category['slug'] ? 'selected' : '' ?>><?= Security::escape($category['name']) ?></option><?php endforeach; ?>
        </select>
        <label for="min_price">Minimum price (GHS)</label>
        <input id="min_price" name="min_price" type="number" min="0" max="99999999.99" step="0.01" value="<?= Security::escape(CatalogueFilters::decimal($filters->minimum)) ?>">
        <label for="max_price">Maximum price (GHS)</label>
        <input id="max_price" name="max_price" type="number" min="0" max="99999999.99" step="0.01" value="<?= Security::escape(CatalogueFilters::decimal($filters->maximum)) ?>">
        <label for="sort">Sort by</label>
        <select id="sort" name="sort"><?php foreach (CatalogueFilters::SORTS as $value => $label): ?><option value="<?= Security::escape($value) ?>" <?= $filters->sort === $value ? 'selected' : '' ?>><?= Security::escape($label) ?></option><?php endforeach; ?></select>
        <label class="check-label"><input name="in_stock" type="checkbox" value="1" <?= $filters->inStock ? 'checked' : '' ?>> Available items only</label>
        <button type="submit">Apply filters</button>
        <a href="/shop">Clear filters</a>
    </form>
</aside>
<section aria-label="Products">
    <p role="status"><?= $result['total'] ?> <?= $result['total'] === 1 ? 'product' : 'products' ?> found</p>
    <?php if (!$result['products']): ?>
        <div class="empty-state"><h2><?= $errors ? 'Please check your filters.' : 'No products found.' ?></h2><p><?= $errors ? 'Correct the filter values and try again.' : 'Try another search or clear your filters.' ?></p><a href="/shop">Show all products</a></div>
    <?php else: ?>
        <div class="product-grid">
        <?php foreach ($result['products'] as $product): ?>
            <article class="product-card">
                <?php if ($product['image_filename']??null): ?><img class="catalogue-product-photo" src="/product-image?id=<?= (int)$product['id'] ?>" alt="<?= Security::escape($product['name']) ?>" loading="lazy"><?php else: ?><div class="product-placeholder" aria-hidden="true">Image to be confirmed</div><?php endif; ?>
                <div class="product-copy">
                    
                    <p class="field-help"><?= Security::escape($product['category_name']) ?></p>
                    <h2><a href="/product?<?= Security::escape(http_build_query(['slug' => $product['slug']])) ?>"><?= Security::escape($product['name']) ?></a></h2>
                    <p class="product-price"><?= Money::format((int)$product['price_minor']) ?></p>
                    <p class="field-help"><?= (int)$product['stock_quantity'] > 0 ? 'Available' : 'Out of stock' ?></p>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
        <?php if ($result['pages'] > 1): ?>
        <nav class="pagination" aria-label="Product pages">
            <?php if ($result['page'] > 1): ?><a href="<?= Security::escape($filters->url($result['page'] - 1)) ?>">← Previous</a><?php endif; ?>
            <span>Page <?= $result['page'] ?> of <?= $result['pages'] ?></span>
            <?php if ($result['page'] < $result['pages']): ?><a href="<?= Security::escape($filters->url($result['page'] + 1)) ?>">Next →</a><?php endif; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
</div>
<?php require dirname(__DIR__).'/shared/footer.php'; ?>
