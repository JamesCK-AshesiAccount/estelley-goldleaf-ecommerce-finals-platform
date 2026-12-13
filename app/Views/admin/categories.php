<?php
// I used AI explanations and suggestions to help with this part: category management. Keep category history instead of deleting it.
use App\Core\Security; require __DIR__.'/header.php';
?>
<h1>Categories.</h1><p>Hiding a category also hides its products from customer browsing.</p>
<div class="table-wrap"><table><thead><tr><th>Name</th><th>URL name</th><th>Visibility</th><th>Action</th></tr></thead><tbody>
<?php foreach ($categories as $category): ?><tr><td><?= Security::escape($category['name']) ?></td><td><?= Security::escape($category['slug']) ?></td><td><?= $category['active']?'Active':'Hidden' ?></td><td><form action="/admin/categories/visibility" method="post"><input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$category['id'] ?>"><input type="hidden" name="active" value="<?= $category['active']?'0':'1' ?>"><button type="submit"><?= $category['active']?'Hide':'Activate' ?></button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<h2>Add category</h2><form action="/admin/categories/save" method="post" class="editor"><input type="hidden" name="_token" value="<?= Security::escape(Security::csrfToken()) ?>">
<label for="name">Category name</label><input id="name" name="name" minlength="2" maxlength="100" required><label for="slug">URL name</label><input id="slug" name="slug" pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="80" required><button type="submit">Add category</button></form>
</main></body></html>
