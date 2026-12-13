<?php
// I used AI explanations and suggestions to help with this part: management list. Hiding a product preserves its order history.
use App\Core\{Security,Money}; require __DIR__.'/header.php';
?>
<h1>Products &amp; stock.</h1><p><a href="/admin/product">Add product →</a> · <a href="/admin/categories">Manage categories</a></p>
<p>Latest 200 products. Stock shown is available stock after active reservations.</p>
<div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Category</th><th>Price</th><th>Stock</th><th>Visibility</th><th>Data</th></tr></thead><tbody>
<?php foreach ($products as $product): ?><tr><td><a href="/admin/product?id=<?= (int)$product['id'] ?>"><?= Security::escape($product['name']) ?></a></td><td><?= Security::escape($product['sku']) ?></td><td><?= Security::escape($product['category_name']) ?></td><td><?= Money::format((int)$product['price_minor']) ?></td><td><?= (int)$product['stock_quantity'] ?></td><td><?= $product['active']?'Active':'Hidden' ?></td><td><?= $product['is_demo']?'Demo':'Confirmed' ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if (!$products): ?><p>No products added yet. Add a category, then your first product.</p><?php endif; ?>
</main></body></html>
