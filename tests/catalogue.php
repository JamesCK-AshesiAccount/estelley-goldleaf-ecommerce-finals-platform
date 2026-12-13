<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: tests. Use --postgres after migration to check the actual database too.
ob_start();
require dirname(__DIR__) . '/bootstrap.php';
use App\Core\{Config, Database, Money, ValidationException};
use App\Services\CatalogueFilters;
use App\Models\ProductRepository;
use App\Controllers\CatalogueController;
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    ++$checks;
    echo 'PASS: ' . $label . PHP_EOL;
}
function rendered(callable $action): string {
    ob_start(); $action(); return ob_get_clean();
}
$postgres = in_array('--postgres', $argv, true);
try {
    if ($postgres) {
        if (!in_array(Config::get('APP_ENV'), ['local', 'testing'], true)) throw new RuntimeException('Use a development database for catalogue tests.');
        $db = Database::connect();
    } else {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec("ATTACH DATABASE ':memory:' AS estelley");
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('CREATE TABLE estelley.categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, slug TEXT NOT NULL UNIQUE, active BOOLEAN NOT NULL DEFAULT true)');
        $db->exec("CREATE TABLE estelley.products (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER NOT NULL REFERENCES categories(id), image_filename TEXT,sku TEXT NOT NULL UNIQUE,
            slug TEXT NOT NULL UNIQUE, name TEXT NOT NULL, description TEXT NOT NULL, price_minor INTEGER NOT NULL CHECK(price_minor >= 0), currency TEXT DEFAULT 'GHS',
            stock_quantity INTEGER NOT NULL CHECK(stock_quantity >= 0), active BOOLEAN NOT NULL DEFAULT false, is_demo BOOLEAN NOT NULL DEFAULT true, created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
    }
    $db->beginTransaction();
    $tag = 'test-' . bin2hex(random_bytes(6));
    $insertCategory = $db->prepare('INSERT INTO estelley.categories (name, slug, active) VALUES (:name, :slug, :active) RETURNING id');
    $categoryIds = [];
    foreach (['main', 'other', 'hidden'] as $type) {
        $insertCategory->bindValue(':name', $tag . ' ' . $type);
        $insertCategory->bindValue(':slug', $tag . '-' . $type);
        $insertCategory->bindValue(':active', $type !== 'hidden', PDO::PARAM_BOOL);
        $insertCategory->execute();
        $categoryIds[$type] = (int)$insertCategory->fetchColumn();
    }
    $insert = $db->prepare('INSERT INTO estelley.products (category_id, sku, slug, name, description, price_minor, stock_quantity, active, is_demo)
        VALUES (:category, :sku, :slug, :name, :description, :price, :stock, :active, true)');
    for ($i = 1; $i <= 19; ++$i) {
        $type = $i === 17 ? 'other' : ($i === 19 ? 'hidden' : 'main');
        $name = $i === 16 ? $tag . ' 100% Care_Kit <script>alert(1)</script>' : $tag . ' Product ' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
        if ($i === 15) $name = $tag . ' 1000 CareXKit'; // Similar text catches unescaped LIKE wildcards.
        foreach (['category' => $categoryIds[$type], 'sku' => $tag . '-' . $i, 'slug' => $tag . '-' . $i, 'name' => $name,
            'description' => $tag . ' <img src=x onerror=alert(1)>', 'price' => $i === 16 ? 777 : $i * 1000,
            'stock' => $i % 3 === 0 || $i === 16 ? 0 : 10] as $key => $value) {
            $insert->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $insert->bindValue(':active', $i !== 18, PDO::PARAM_BOOL);
        $insert->execute();
    }
    $model = new ProductRepository($db);
    $base = ['q' => $tag, 'category' => $tag . '-main'];
    $search = fn(array $extra = []) => $model->search(CatalogueFilters::from(array_replace($base, $extra)));
    $result = $search();
    check($result['total'] === 16 && count($result['products']) === 12 && $result['pages'] === 2, 'Catalogue counts and paginates visible products');
    check(count($search(['page' => '2'])['products']) === 4, 'Second page returns remaining products');
    check($search(['page' => '9999'])['page'] === 2, 'Out-of-range page falls back to the last page');
    check($model->search(CatalogueFilters::from(['q' => $tag]))['total'] === 17, 'Inactive products and inactive categories are excluded');
    check($search(['category' => $tag . '-other'])['total'] === 1, 'Category filter restricts the result');
    check($search(['in_stock' => '1'])['total'] === 10, 'Availability filter excludes zero stock');
    check($search(['min_price' => '20', 'max_price' => '40'])['total'] === 3, 'Price bounds include both endpoints');
    check((int)$search(['sort' => 'price_asc'])['products'][0]['price_minor'] === 777, 'Low-to-high sorting uses numeric price');
    check((int)$search(['sort' => 'price_desc'])['products'][0]['price_minor'] === 15000, 'High-to-low sorting uses numeric price');
    check($search(['q' => $tag . ' 100%'])['total'] === 1, 'Percent sign in search is literal');
    check($search(['q' => 'Care_Kit'])['total'] === 1, 'Underscore in search is literal');
    check($search(['q' => strtoupper($tag) . ' PRODUCT 01'])['total'] === 1, 'Search is case insensitive');
    check($search(['q' => "' OR 1=1 --"])['total'] === 0, 'SQL injection text cannot change the query');
    check($search(['q' => $tag . ' no-match'])['total'] === 0, 'No matching products returns an empty result');
    $slugs = array_column($model->categories(), 'slug');
    check(in_array($tag . '-main', $slugs, true) && !in_array($tag . '-hidden', $slugs, true), 'Only active categories appear in filters');
    check($model->bySlug($tag . '-1') !== null && $model->bySlug($tag . '-18') === null && $model->bySlug($tag . '-19') === null, 'Detail lookup enforces product and category visibility');
    check($model->bySlug("' OR 1=1 --") === null, 'Detail lookup binds slug input safely');
    foreach ([['sort' => 'price; DROP TABLE users'], ['min_price' => '-1'], ['min_price' => '1e3'], ['min_price' => '10.005'],
        ['min_price' => '50', 'max_price' => '10'], ['category' => ['bad']], ['page' => '0'], ['q' => str_repeat('a', 101)], ['in_stock' => 'yes']] as $input) {
        try { CatalogueFilters::from($input); throw new RuntimeException('Invalid filter was accepted.'); }
        catch (ValidationException $error) { check(count($error->errors) > 0, 'Invalid filter input is rejected'); }
    }
    check(Money::parse('10.01') === 1001 && Money::parse('0') === 0 && Money::parse('0.1') === 10, 'Decimal input converts to exact pesewas');
    check(Money::format(100001) === 'GHS 1,000.01', 'Money display keeps exact decimal places');
    $link = CatalogueFilters::from(array_replace($base, ['min_price' => '10.01', 'in_stock' => '1']))->url(2);
    check(str_contains($link, 'min_price=10.01') && str_contains($link, 'page=2') && str_contains($link, 'in_stock=1'), 'Pagination links preserve filters');
    $controller = new CatalogueController($db);
    $_GET = $base;
    $page = rendered(fn() => $controller->index());
    check(str_contains($page, '&lt;script&gt;') && !str_contains($page, '<script>alert'), 'Catalogue escapes product names');
    $_GET = ['slug' => $tag . '-16'];
    $page = rendered(fn() => $controller->show());
    check(str_contains($page, 'Product specifications and package contents will be confirmed'), 'Sample product description does not claim approved specifications');
    $approveFixture = $db->prepare('UPDATE estelley.products SET is_demo = false WHERE slug = :slug');
    $approveFixture->execute(['slug' => $tag . '-16']);
    $page = rendered(fn() => $controller->show());
    check(str_contains($page, '&lt;img') && !str_contains($page, '<img src=x'), 'Detail page escapes stored descriptions');
    $_GET = ['slug' => ['bad']];
    rendered(fn() => $controller->show());
    check(http_response_code() === 404, 'Malformed detail request returns 404');
    $_GET = ['slug' => $tag . '-18'];
    rendered(fn() => $controller->show());
    check(http_response_code() === 404, 'Hidden product URL returns 404');
    $_GET = ['sort' => 'bad'];
    $page = rendered(fn() => $controller->index());
    check(http_response_code() === 422 && str_contains($page, 'Please check your filters.'), 'Invalid filter request returns helpful status 422');
    $db->rollBack();
    echo 'Completed ' . $checks . ' catalogue checks on ' . ($postgres ? 'PostgreSQL' : 'isolated SQLite') . ". Test rows rolled back.\n";
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, $error instanceof PDOException ? "Catalogue test failed (PDOException). Check connection and migrations.\n" : $error->getMessage() . "\n");
    exit(1);
} finally { ob_end_flush(); }
