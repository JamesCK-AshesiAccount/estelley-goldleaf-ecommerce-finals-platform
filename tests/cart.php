<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: cart tests. --postgres uses development data inside a rolled-back transaction.
ob_start();
require dirname(__DIR__) . '/bootstrap.php';
use App\Core\{Config, Database, Security, SessionCart, AuthSession, Router, ValidationException};
use App\Models\ProductRepository;
use App\Services\CartService;
use App\Controllers\CartController;
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    ++$checks; echo 'PASS: ' . $label . PHP_EOL;
}
function rejected(callable $action): bool {
    try { $action(); } catch (ValidationException $error) { return true; }
    return false;
}
function rendered(callable $action): string { ob_start(); $action(); return ob_get_clean(); }
session_save_path(sys_get_temp_dir());
Security::startSession();
$postgres = in_array('--postgres', $argv, true);
try {
    if ($postgres) {
        if (!in_array(Config::get('APP_ENV'), ['local', 'testing'], true)) throw new RuntimeException('Use a development database for this test.');
        $db = Database::connect();
    } else {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec("ATTACH DATABASE ':memory:' AS estelley");
        $db->exec('CREATE TABLE estelley.categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, slug TEXT UNIQUE, active BOOLEAN DEFAULT true)');
        $db->exec("CREATE TABLE estelley.products (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER, image_filename TEXT,sku TEXT UNIQUE, slug TEXT UNIQUE,
            name TEXT, description TEXT, price_minor INTEGER, currency TEXT DEFAULT 'GHS', stock_quantity INTEGER, active BOOLEAN, is_demo BOOLEAN DEFAULT true)");
    }
    $db->beginTransaction();
    $tag = 'cart-test-' . bin2hex(random_bytes(6));
    $category = $db->prepare('INSERT INTO estelley.categories (name, slug, active) VALUES (:name, :slug, :active) RETURNING id');
    $categories = [];
    foreach ([true, false] as $active) {
        $category->bindValue(':name', $tag);
        $category->bindValue(':slug', $tag . ($active ? '-active' : '-hidden'));
        $category->bindValue(':active', $active, PDO::PARAM_BOOL);
        $category->execute(); $categories[] = (int)$category->fetchColumn();
    }
    $insert = $db->prepare('INSERT INTO estelley.products (category_id, sku, slug, name, description, price_minor, stock_quantity, active, is_demo)
        VALUES (:category, :sku, :slug, :name, :description, :price, :stock, :active, true) RETURNING id');
    $ids = [];
    for ($i = 0; $i < 4; ++$i) {
        foreach (['category' => $categories[$i === 3 ? 1 : 0], 'sku' => $tag . '-' . $i, 'slug' => $tag . '-' . $i,
            'name' => '<script>alert(1)</script>', 'description' => 'Fictional cart test item', 'price' => 9550, 'stock' => $i === 1 ? 0 : 10] as $key => $value) {
            $insert->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $insert->bindValue(':active', $i !== 2, PDO::PARAM_BOOL);
        $insert->execute(); $ids[] = (int)$insert->fetchColumn();
    }
    $products = new ProductRepository($db);
    $service = new CartService($products);
    $_SESSION['cart'] = [];
    check($service->snapshot()['subtotal_minor'] === 0, 'Empty cart has zero subtotal');
    $service->add($ids[0], 2);
    check(SessionCart::items() === [$ids[0] => 2] && SessionCart::count() === 2, 'Guest cart stores only product ID and quantity');
    check($service->snapshot()['subtotal_minor'] === 19100, 'Subtotal uses exact database price in pesewas');
    $service->add($ids[0], 3);
    check(count(SessionCart::items()) === 1 && SessionCart::items()[$ids[0]] === 5, 'Repeated add increases one existing entry');
    $service->update($ids[0], 4);
    check($service->snapshot()['subtotal_minor'] === 38200, 'Quantity update recalculates the line total');
    check(rejected(fn() => $service->add($ids[0], 7)) && SessionCart::items()[$ids[0]] === 4, 'Combined quantity cannot exceed stock and failed add preserves the cart');
    check(rejected(fn() => $service->add($ids[0], -1)), 'Service rejects negative additions');
    check(rejected(fn() => $service->update($ids[0], 11)), 'Update cannot exceed available stock');
    foreach ([$ids[1], $ids[2], $ids[3]] as $id) check(rejected(fn() => $service->add($id, 1)), 'Out-of-stock or hidden product/category cannot be added');
    check(rejected(fn() => $service->update($ids[1], 1)), 'Quantity update cannot add an absent item');
    foreach (['0', '-1', '1.5', '1e2', '100', '01', ['1'], null] as $quantity) check(rejected(fn() => CartService::quantity($quantity)), 'Malformed quantity is rejected');
    check(rejected(fn() => CartService::productId("1 OR 1=1")) && rejected(fn() => CartService::productId(['1'])), 'Malformed product IDs are rejected');
    $updatePrice = $db->prepare('UPDATE estelley.products SET price_minor = :price WHERE id = :id');
    $updatePrice->execute(['price' => 10550, 'id' => $ids[0]]);
    check($service->snapshot()['subtotal_minor'] === 42200, 'Cart refresh uses current database prices');
    $updateStock = $db->prepare('UPDATE estelley.products SET stock_quantity = :stock WHERE id = :id');
    $updateStock->execute(['stock' => 2, 'id' => $ids[0]]);
    check($service->snapshot()['has_issues'], 'Stock reductions are flagged without silently changing quantity');
    $service->update($ids[0], 2);
    check(!$service->snapshot()['has_issues'], 'Reducing quantity resolves a stock issue');
    SessionCart::set($ids[2], 1);
    check($service->snapshot()['has_issues'] && $service->snapshot()['lines'][1]['product'] === null, 'Hidden cart item does not leak its product data');
    SessionCart::remove($ids[2]);
    $controller = new CartController($db);
    $page = rendered(fn() => $controller->index());
    check(str_contains($page, '&lt;script&gt;') && !str_contains($page, '<script>alert'), 'Cart escapes product names');
    $router = new Router();
    $router->add('POST', '/cart/add', [$controller, 'add']);
    $router->add('POST', '/cart/update', [$controller, 'update']);
    $router->add('POST', '/cart/remove', [$controller, 'remove']);
    $_POST = ['product_id' => (string)$ids[0], 'quantity' => '1', 'price_minor' => '1'];
    rendered(fn() => $router->dispatch('POST', '/cart/add'));
    check(http_response_code() === 403 && SessionCart::items()[$ids[0]] === 2, 'Missing CSRF token cannot change the cart');
    $_POST['_token'] = Security::csrfToken();
    $updateStock->execute(['stock' => 10, 'id' => $ids[0]]);
    rendered(fn() => $router->dispatch('POST', '/cart/add'));
    check(http_response_code() === 303 && $service->snapshot()['subtotal_minor'] === 31650, 'Valid POST redirects and ignores a forged posted price');
    check((int)$products->byIds([$ids[0]])[$ids[0]]['stock_quantity'] === 10, 'Cart operations do not reserve or deduct inventory');
    $_POST['quantity'] = '0';
    rendered(fn() => $router->dispatch('POST', '/cart/update'));
    check(SessionCart::items()[$ids[0]] === 3 && $_SESSION['cart_message']['error'], 'Invalid update preserves cart and queues an error');
    rendered(fn() => $router->dispatch('GET', '/cart/remove'));
    check(http_response_code() === 405 && SessionCart::count() === 3, 'GET cannot remove an item');
    rendered(fn() => $router->dispatch('POST', '/cart/remove'));
    check(SessionCart::count() === 0, 'Valid remove empties the cart');
    $page = rendered(fn() => $controller->index());
    check(str_contains($page, 'Your shopping bag is empty.'), 'Empty-cart page is shown after removal');
    SessionCart::set($ids[0], 2);
    $oldSession = session_id();
    AuthSession::login(1);
    check(session_id() !== $oldSession && SessionCart::items()[$ids[0]] === 2, 'Login rotates session ID while retaining guest cart');
    AuthSession::forget();
    check(SessionCart::count() === 0 && !isset($_SESSION['user_id']), 'Logout clears cart and identity for the next user');
    $_SESSION['cart'] = ['bad' => 1, 0 => 1, 10 => -1, 11 => ['quantity' => 2], 12 => 100, 13 => 2];
    check(SessionCart::items() === [13 => 2], 'Malformed stored entries are discarded');
    $_SESSION['cart'] = [];
    for ($i = 1; $i <= 50; ++$i) SessionCart::set($i, 1);
    check(rejected(fn() => SessionCart::set(51, 1)) && count(SessionCart::items()) === 50, 'Distinct cart lines are limited to 50');
    $db->rollBack();
    echo "Completed {$checks} cart checks on " . ($postgres ? 'PostgreSQL' : 'isolated SQLite') . ". Test rows rolled back.\n";
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, $error instanceof PDOException ? "Cart test failed (PDOException). Check connection and catalogue migration.\n" : $error->getMessage() . "\n");
    exit(1);
} finally {
    $_SESSION = [];
    session_destroy();
    ob_end_flush();
}
