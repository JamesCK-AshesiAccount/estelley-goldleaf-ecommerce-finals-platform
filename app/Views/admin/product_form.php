<?php
// I used AI explanations and suggestions to help with this part: product editor. Available stock changes use their own audited action.
use App\Core\Security; require __DIR__.'/header.php';
?>
<p><a href="/admin/products">← Back to products</a></p><h1><?= $product?'Edit product.':'Add product.' ?></h1>
<?php if ($errors): ?><div class="form-errors" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= Security::escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="/admin/products/save" method="post" class="editor">
<input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
<?php if ($product): ?><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><input type="hidden" name="version" value="<?= Security::escape((string)($values['version']??$product['version'])) ?>"><?php endif; ?>
<label for="name">Product name</label><input id="name" name="name" minlength="2" maxlength="150" required value="<?= Security::escape((string)$values['name']) ?>">
<label for="sku">SKU / product code</label><input id="sku" name="sku" maxlength="60" required value="<?= Security::escape((string)$values['sku']) ?>"><p class="field-help">A unique stock code, for example DEMO-THERM-002.</p>
<label for="slug">URL name</label><input id="slug" name="slug" maxlength="100" pattern="[a-z0-9]+(-[a-z0-9]+)*" required value="<?= Security::escape((string)$values['slug']) ?>"><p class="field-help">Use a unique lowercase name with hyphens, such as demo-digital-thermometer.</p>
<label for="category_id">Category</label><select id="category_id" name="category_id" required><option value="">Choose a category</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (string)$values['category_id']===(string)$category['id']?'selected':'' ?>><?= Security::escape($category['name']) ?><?= $category['active']?'':' (hidden)' ?></option><?php endforeach; ?></select>
<label for="description">Description</label><textarea id="description" name="description" rows="5" minlength="10" maxlength="5000" required><?= Security::escape((string)$values['description']) ?></textarea>
<label for="price">Price (GHS)</label><input id="price" name="price" type="number" min="0" max="99999999.99" step="0.01" required value="<?= Security::escape((string)$values['price']) ?>">
<?php if (!$product): ?><label for="initial_stock">Initial available stock</label><input id="initial_stock" name="initial_stock" type="number" min="0" max="1000000" step="1" required value="<?= Security::escape((string)($values['initial_stock']??'0')) ?>"><?php endif; ?>
<label class="check-label"><input type="checkbox" name="active" value="1" <?= $values['active']?'checked':'' ?>> Show in the shop (category must also be active)</label>
<label class="check-label"><input type="checkbox" name="is_demo" value="1" <?= $values['is_demo']?'checked':'' ?>> Demonstration product, price and stock</label>
<p class="field-help">Save a new product first, then upload its photo below. Keep demonstration records labelled until actual business details are confirmed.</p>
<button type="submit">Save product</button></form>
<?php if ($product): ?>
<h2>Product photo</h2>
<?php if ($product['image_filename']??null): ?><img class="admin-product-photo" src="/product-image?id=<?= (int)$product['id'] ?>" alt="<?= Security::escape($product['name']) ?>"><?php endif; ?>
<form action="/admin/products/image" method="post" enctype="multipart/form-data" class="editor">
<input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><input type="hidden" name="version" value="<?= (int)$product['version'] ?>">
<label for="image">Upload or replace photo</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"><p>JPEG, PNG or WebP, up to 4 MB and 12 megapixels. Use a photo you have permission to publish.</p>
<button type="submit">Save photo</button><?php if ($product['image_filename']??null): ?><button type="submit" name="remove" value="1">Remove photo</button><?php endif; ?></form>
<h2>Adjust available stock</h2><p>Current available stock: <?= (int)$product['stock_quantity'] ?>. Use a change, not a replacement total: +5 adds five units; -2 removes two.</p>
<form action="/admin/products/stock" method="post" class="editor"><input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
<label for="quantity_change">Stock change</label><input id="quantity_change" name="quantity_change" type="number" step="1" min="-1000000" max="1000000" required>
<label for="reason">Reason</label><input id="reason" name="reason" minlength="5" maxlength="250" required placeholder="For example: demonstration stock replenishment"><button type="submit">Record stock adjustment</button></form>
<h2>Recent administrator stock entries</h2><p>Checkout reservations and releases are recorded separately through order items and order status.</p>
<div class="table-wrap"><table><thead><tr><th>Change</th><th>Available after change</th><th>Reason</th></tr></thead><tbody><?php foreach ($movements as $movement): ?><tr><td><?= (int)$movement['quantity_change'] ?></td><td><?= (int)$movement['resulting_quantity'] ?></td><td><?= Security::escape($movement['reason']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?></main></body></html>
