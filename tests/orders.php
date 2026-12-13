<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: tests: real service transactions, isolated fixtures and ownership checks.
ob_start();
require dirname(__DIR__) . '/bootstrap.php';
use App\Core\{Config, Database, Security, SessionCart, Router, ValidationException};
use App\Models\{UserRepository, OrderRepository};
use App\Services\{CheckoutService, ReservationService, DeliveryDetails};
use App\Controllers\CheckoutController;
$checks = 0; $userIds = []; $productIds = []; $categoryId = null;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    ++$checks; echo 'PASS: ' . $label . PHP_EOL;
}
function rejected(callable $action): bool { try { $action(); } catch (ValidationException $error) { return true; } return false; }
function rendered(callable $action): string { ob_start(); $action(); return ob_get_clean(); }
session_save_path(sys_get_temp_dir()); Security::startSession();
$postgres = in_array('--postgres', $argv, true);
$failed = false;
try {
    if ($postgres) {
        if (!in_array(Config::get('APP_ENV'), ['local', 'testing'], true)) throw new RuntimeException('Use a development database for this test.');
        $db = Database::connect();
    } else {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec("ATTACH DATABASE ':memory:' AS estelley");
        $db->exec("CREATE TABLE estelley.users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT UNIQUE, password_hash TEXT, role TEXT DEFAULT 'customer', status TEXT DEFAULT 'active', created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $db->exec('CREATE TABLE estelley.categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, slug TEXT UNIQUE, active BOOLEAN DEFAULT true)');
        $db->exec("CREATE TABLE estelley.products (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER, image_filename TEXT,sku TEXT UNIQUE, slug TEXT UNIQUE, name TEXT,
            description TEXT, price_minor INTEGER, currency TEXT DEFAULT 'GHS', stock_quantity INTEGER CHECK(stock_quantity >= 0), active BOOLEAN DEFAULT true, is_demo BOOLEAN DEFAULT true)");
        $db->exec("CREATE TABLE estelley.orders (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, reference TEXT UNIQUE, checkout_key TEXT,
            status TEXT DEFAULT 'awaiting_payment', recipient_name TEXT, phone TEXT, address TEXT, city TEXT, region TEXT, delivery_notes TEXT,
            subtotal_minor INTEGER, delivery_fee_minor INTEGER, total_minor INTEGER CHECK(total_minor = subtotal_minor + delivery_fee_minor),
            currency TEXT DEFAULT 'GHS', is_demo BOOLEAN DEFAULT true, expires_at INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP, UNIQUE(user_id, checkout_key))");
        $db->exec('CREATE TABLE estelley.order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, product_name TEXT, sku TEXT,
            quantity INTEGER, unit_price_minor INTEGER, line_total_minor INTEGER CHECK(line_total_minor = unit_price_minor * quantity), UNIQUE(order_id, product_id))');
    }
    $tag = 'order-test-' . bin2hex(random_bytes(6));
    $users = new UserRepository($db);
    for ($i = 0; $i < 2; ++$i) $userIds[] = (int)$users->createCustomer('Fictional checkout tester', $tag . '-' . $i . '@example.test', password_hash('Fictional test password!', PASSWORD_BCRYPT, ['cost' => 4]))['id'];
    $insert = $db->prepare('INSERT INTO estelley.categories (name, slug) VALUES (:name, :slug) RETURNING id');
    $insert->execute(['name' => $tag, 'slug' => $tag]); $categoryId = (int)$insert->fetchColumn();
    $insert = $db->prepare("INSERT INTO estelley.products (category_id, sku, slug, name, description, price_minor, stock_quantity, active)
        VALUES (:category, :sku, :slug, :name, 'Fictional test product', :price, :stock, true) RETURNING id");
    for ($i = 0; $i < 2; ++$i) {
        $insert->execute(['category' => $categoryId, 'sku' => $tag . '-' . $i, 'slug' => $tag . '-' . $i, 'name' => $tag . ' Product ' . $i, 'price' => 9550 + $i * 1000, 'stock' => 10]);
        $productIds[] = (int)$insert->fetchColumn();
        $insert->closeCursor();
    }
    $checkout = new CheckoutService($db); $reservations = new ReservationService($db); $orders = new OrderRepository($db);
    $stock = function (int $id) use ($db): int { $q = $db->prepare('SELECT stock_quantity FROM estelley.products WHERE id = ?'); $q->execute([$id]); return (int)$q->fetchColumn(); };
    $countOrders = function () use ($db, $userIds): int { $q = $db->prepare('SELECT COUNT(*) FROM estelley.orders WHERE user_id = ?'); $q->execute([$userIds[0]]); return (int)$q->fetchColumn(); };
    $delivery = ['recipient_name' => 'Fictional Recipient', 'phone' => '0200000000', 'address' => 'Demo House, Example Street', 'city' => 'Accra', 'region' => 'Greater Accra', 'delivery_notes' => 'Fictional delivery instructions'];
    check(DeliveryDetails::validate($delivery)['region'] === 'Greater Accra', 'Valid Greater Accra delivery details accepted');
    foreach ([['phone' => 'bad'], ['address' => 'short'], ['region' => 'Ashanti'], ['recipient_name' => ['bad']], ['delivery_notes' => str_repeat('a', 501)]] as $bad) check(rejected(fn() => DeliveryDetails::validate(array_replace($delivery, $bad))), 'Invalid delivery input rejected');
    $_SESSION['cart'] = [$productIds[0] => 2];
    $quote = $checkout->quote(); $key = bin2hex(random_bytes(32));
    check($quote['total_minor'] === 22100, 'Checkout quote includes current prices and demo delivery fee');
    $reference = $checkout->place($userIds[0], $delivery + ['total_minor' => 1, 'user_id' => $userIds[1]], SessionCart::items(), $key, $quote['fingerprint']);
    $order = $orders->forCustomer($reference, $userIds[0]);
    check($order && $order['status'] === 'awaiting_payment' && (int)$order['total_minor'] === 22100, 'Order ignores forged totals and starts unpaid');
    check($stock($productIds[0]) === 8, 'Creating an order reserves stock once');
    $same = $checkout->place($userIds[0], [], [], $key, $quote['fingerprint']);
    check($same === $reference && $countOrders() === 1 && $stock($productIds[0]) === 8, 'Repeated submission returns the same order without another deduction');
    check($orders->forCustomer($reference, $userIds[1]) === null && !$orders->recent($userIds[1]), 'Another customer cannot read the order');
    check(rejected(fn() => $reservations->cancel($reference, $userIds[1])) && $stock($productIds[0]) === 8, 'Another customer cannot cancel the order');
    $changePrice = $db->prepare('UPDATE estelley.products SET price_minor = :price WHERE id = :id');
    $changePrice->execute(['price' => 12000, 'id' => $productIds[0]]);
    check((int)$orders->items((int)$order['id'])[0]['unit_price_minor'] === 9550, 'Order item prices stay fixed after catalogue prices change');
    $before = $countOrders();
    check(rejected(fn() => $checkout->place($userIds[0], $delivery, SessionCart::items(), bin2hex(random_bytes(32)), $quote['fingerprint'])), 'Stale price quote cannot silently charge a different amount');
    check($countOrders() === $before && $stock($productIds[0]) === 8, 'Failed checkout rolls back its placeholder order and stock changes');
    $reservations->cancel($reference, $userIds[0]);
    $reservations->cancel($reference, $userIds[0]);
    check($stock($productIds[0]) === 10 && $orders->forCustomer($reference, $userIds[0])['status'] === 'cancelled', 'Repeated cancellation restores stock only once');
    $quote = $checkout->quote();
    $expiredRef = $checkout->place($userIds[0], $delivery, SessionCart::items(), bin2hex(random_bytes(32)), $quote['fingerprint']);
    $expiredOrder = $orders->forCustomer($expiredRef, $userIds[0]);
    $expire = $db->prepare('UPDATE estelley.orders SET expires_at = :time WHERE id = :id');
    $expire->execute(['time' => time() - 1, 'id' => $expiredOrder['id']]);
    check($reservations->expire((int)$expiredOrder['id']) === 1 && $stock($productIds[0]) === 10, 'Expired order releases its reservation');
    check($reservations->expire((int)$expiredOrder['id']) === 0 && $stock($productIds[0]) === 10, 'Repeated expiry does not increase stock again');
    $paidRef = $checkout->place($userIds[0], $delivery, SessionCart::items(), bin2hex(random_bytes(32)), $quote['fingerprint']);
    // Test-only state, not a payment verification path in the application.
    $paid = $db->prepare("UPDATE estelley.orders SET status = 'paid' WHERE reference = :reference"); $paid->execute(['reference' => $paidRef]);
    $reservations->cancel($paidRef, $userIds[0]);
    check($stock($productIds[0]) === 8 && $orders->forCustomer($paidRef, $userIds[0])['status'] === 'paid', 'Customer cannot cancel a paid order through unpaid cancellation');
    $_SESSION['cart'] = [$productIds[0] => 9];
    check(rejected(fn() => $checkout->place($userIds[0], $delivery, SessionCart::items(), bin2hex(random_bytes(32)), $quote['fingerprint'])), 'Insufficient stock prevents order creation');
    check(rejected(fn() => $checkout->place($userIds[0], $delivery, [], bin2hex(random_bytes(32)), $quote['fingerprint'])), 'Empty cart cannot create an order');
    $_SESSION['cart'] = [$productIds[1] => 1]; $quote = $checkout->quote();
    $disable = $db->prepare('UPDATE estelley.users SET status = :status WHERE id = :id');
    $disable->execute(['status' => 'disabled', 'id' => $userIds[1]]);
    check(rejected(fn() => $checkout->place($userIds[1], $delivery, SessionCart::items(), bin2hex(random_bytes(32)), $quote['fingerprint'])), 'Disabled customer cannot create an order');
    $disable->execute(['status' => 'active', 'id' => $userIds[1]]);
    if (!$postgres) {
        $db->exec('CREATE TEMP TRIGGER fail_test_item BEFORE INSERT ON estelley.order_items BEGIN SELECT RAISE(ABORT, \'Simulated item insert failure\'); END');
        $before = $countOrders();
        try { $checkout->place($userIds[0], $delivery, SessionCart::items(), bin2hex(random_bytes(32)), $quote['fingerprint']); throw new RuntimeException('Forced item failure was not raised.'); }
        catch (PDOException $error) { check($stock($productIds[1]) === 10 && $countOrders() === $before, 'Failure after stock deduction rolls back all changes'); }
        $db->exec('DROP TRIGGER fail_test_item');
    }
    $controller = new CheckoutController($db); $router = new Router(); $router->add('POST', '/checkout', [$controller, 'place']);
    $_SESSION['user_id'] = $userIds[0]; $_POST = $delivery;
    rendered(fn() => $router->dispatch('POST', '/checkout'));
    check(http_response_code() === 403, 'Checkout requires CSRF protection');
    $page = rendered(fn() => $controller->form());
    check(str_contains($page, 'name="checkout_key"') && str_contains($page, 'Delivery:') && str_contains($page, 'commercial delivery charge is awaiting confirmation'), 'Checkout renders a request key and clear indicative delivery fee');
    $_POST = $delivery + ['_token' => Security::csrfToken(), 'checkout_key' => $_SESSION['checkout_form']['key']];
    $before = $countOrders(); rendered(fn() => $router->dispatch('POST', '/checkout'));
    check(http_response_code() === 303 && !SessionCart::items() && $countOrders() === $before + 1, 'Successful form submission clears cart after order commit');
    rendered(fn() => $router->dispatch('POST', '/checkout'));
    check($countOrders() === $before + 1, 'Repeated browser form submission is idempotent even after cart is cleared');
    $_SESSION['cart'] = [$productIds[0] => 1];
    rendered(fn() => $router->dispatch('POST', '/checkout'));
    check(SessionCart::items() === [$productIds[0] => 1] && $countOrders() === $before + 1, 'Replaying an old order form does not erase a new shopping cart');
    $_SESSION['user_id'] = $userIds[1]; $_GET = ['reference' => $reference]; rendered(fn() => $controller->show());
    check(http_response_code() === 404, 'Order HTTP handler hides another customer order');
    unset($_SESSION['user_id']); rendered(fn() => $controller->orders());
    check(http_response_code() === 303, 'Guest order access redirects to login');
    echo "Completed {$checks} checkout checks on " . ($postgres ? 'PostgreSQL' : 'isolated SQLite') . ". Concurrent PostgreSQL races require a separate worker test.\n";
} catch (Throwable $error) {
    $failed = true;
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, $error instanceof PDOException ? "Checkout test failed (PDOException). Check private configuration and migration 003.\n" : $error->getMessage() . "\n");
} finally {
    if (isset($db) && $userIds) {
        try {
            $db->beginTransaction();
            foreach ($userIds as $id) {
                $delete = $db->prepare('DELETE FROM estelley.order_items WHERE order_id IN (SELECT id FROM estelley.orders WHERE user_id = ?)'); $delete->execute([$id]);
                $delete = $db->prepare('DELETE FROM estelley.orders WHERE user_id = ?'); $delete->execute([$id]);
            }
            foreach ($productIds as $id) { $delete = $db->prepare('DELETE FROM estelley.products WHERE id = ?'); $delete->execute([$id]); }
            if ($categoryId !== null) { $delete = $db->prepare('DELETE FROM estelley.categories WHERE id = ?'); $delete->execute([$categoryId]); }
            foreach ($userIds as $id) { $delete = $db->prepare('DELETE FROM estelley.users WHERE id = ?'); $delete->execute([$id]); }
            $db->commit(); echo "Fictional checkout fixtures removed.\n";
        } catch (Throwable $cleanupError) { if ($db->inTransaction()) $db->rollBack(); $failed = true; fwrite(STDERR, "Test fixture cleanup failed. Retain the test run for inspection before retrying.\n"); }
    }
    $_SESSION = []; session_destroy(); ob_end_flush();
}
exit($failed ? 1 : 0);
