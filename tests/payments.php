<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: payment boundary tests. The fake gateway never contacts Paystack.
ob_start();
require dirname(__DIR__) . '/bootstrap.php';
use App\Core\{Config, Database, Security, Router, ValidationException};
use App\Models\{PaymentRepository, UserRepository};
use App\Services\{PaymentGateway, PaymentService, PaystackClient, PaystackWebhook};
use App\Controllers\PaymentController;
final class FakeGateway implements PaymentGateway
{
    public array $payloads = []; public array $responses = []; public int $verifyCalls = 0; public bool $failInitialize = false;
    public function initialize(array $payload): array { $this->payloads[] = $payload; if ($this->failInitialize) throw new RuntimeException('Simulated gateway timeout.'); return ['reference' => $payload['reference'], 'authorization_url' => 'https://checkout.paystack.com/fictional-test']; }
    public function verify(string $reference): array { ++$this->verifyCalls; return $this->responses[$reference] ?? throw new RuntimeException('Fake response not configured.'); }
}
$checks = 0; $userIds = []; $failed = false; $stage = 'database connection';
function safeDatabaseError(PDOException $error): string {
    $state = (string)($error->errorInfo[0] ?? $error->getCode());
    if (!preg_match('/^[A-Z0-9]{5}$/D', $state)) $state = 'unknown';
    $reason = ['42P01' => 'missing table', '42703' => 'missing column', '23503' => 'foreign key constraint',
        '23505' => 'duplicate key', '23514' => 'check constraint', '23502' => 'missing required value',
        '42501' => 'database permission', '22P02' => 'invalid database input', '25P02' => 'transaction already failed'];
    return 'SQLSTATE ' . $state . ' (' . ($reason[$state] ?? 'database operation failed') . ')';
}
function check(bool $condition, string $label): void { global $checks; if (!$condition) throw new RuntimeException('FAIL: ' . $label); ++$checks; echo 'PASS: ' . $label . PHP_EOL; }
function rejected(callable $action): bool { try { $action(); } catch (ValidationException $error) { return true; } return false; }
function rendered(callable $action): string { ob_start(); $action(); return ob_get_clean(); }
session_save_path(sys_get_temp_dir()); Security::startSession();
$postgres = in_array('--postgres', $argv, true);
try {
    if ($postgres) {
        if (!in_array(Config::get('APP_ENV'), ['local', 'testing'], true)) throw new RuntimeException('Use a development database.');
        $db = Database::connect();
        $stage = 'checking required tables';
        $lookup = $db->prepare('SELECT to_regclass(:name)');
        foreach (['users', 'orders', 'payments', 'payment_events'] as $table) {
            $lookup->execute(['name' => 'estelley.' . $table]);
            if (!$lookup->fetchColumn()) throw new RuntimeException('Missing estelley.' . $table . '. Run Estelley: apply database migrations before testing. No new fixtures created.');
        }
    } else {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec("ATTACH DATABASE ':memory:' AS estelley");
        $db->exec("CREATE TABLE estelley.users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT UNIQUE, password_hash TEXT, role TEXT DEFAULT 'customer', status TEXT DEFAULT 'active', created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $db->exec("CREATE TABLE estelley.orders (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, reference TEXT UNIQUE, checkout_key TEXT, status TEXT DEFAULT 'awaiting_payment',
            recipient_name TEXT, phone TEXT, address TEXT, city TEXT, region TEXT, delivery_notes TEXT, subtotal_minor INTEGER, delivery_fee_minor INTEGER, total_minor INTEGER,
            currency TEXT DEFAULT 'GHS', is_demo BOOLEAN DEFAULT true, expires_at INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP, UNIQUE(user_id,checkout_key))");
        $db->exec("CREATE TABLE estelley.payments (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER UNIQUE, reference TEXT UNIQUE, amount_minor INTEGER, currency TEXT, email TEXT,
            state TEXT DEFAULT 'initializing', authorization_url TEXT, gateway_id TEXT UNIQUE, gateway_status TEXT, verified_at INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $db->exec('CREATE TABLE estelley.payment_events (event_key TEXT PRIMARY KEY, payment_reference TEXT, processed BOOLEAN DEFAULT false, received_at INTEGER)');
    }
    $stage = 'creating fictional user fixtures';
    $tag = 'payment-test-' . bin2hex(random_bytes(6));
    $users = new UserRepository($db);
    for ($i = 0; $i < 2; ++$i) $userIds[] = (int)$users->createCustomer('Fictional payment tester', $tag . '-' . $i . '@example.test', password_hash('Fictional test password!', PASSWORD_BCRYPT, ['cost' => 4]))['id'];
    $stage = 'creating fictional order fixtures';
    $orders = [];
    $insert = $db->prepare("INSERT INTO estelley.orders (user_id, reference, checkout_key, recipient_name, phone, address, city, region, delivery_notes, subtotal_minor, delivery_fee_minor, total_minor, expires_at)
        VALUES (:user, :reference, :key, 'Fictional recipient', '0200000000', 'Fictional test address', 'Accra', 'Greater Accra', '', 10000, 3000, 13000, :expires) RETURNING id");
    for ($i = 0; $i < 6; ++$i) {
        $reference = 'eg-' . bin2hex(random_bytes(16));
        $insert->execute(['user' => $userIds[0], 'reference' => $reference, 'key' => bin2hex(random_bytes(32)), 'expires' => time() + 1200]);
        $orders[] = ['id' => (int)$insert->fetchColumn(), 'reference' => $reference]; $insert->closeCursor();
    }
    $fake = new FakeGateway(); $repository = new PaymentRepository($db); $service = new PaymentService($db, $fake);
    $stage = 'initializing first payment through fake gateway';
    $url = $service->start($orders[0]['reference'], $userIds[0]);
    $payment = $repository->forOrder($orders[0]['id']); $reference = $payment['reference'];
    check($url === 'https://checkout.paystack.com/fictional-test' && (int)$payment['amount_minor'] === 13000, 'Initialization uses the saved order amount');
    check($fake->payloads[0]['currency'] === 'GHS' && $fake->payloads[0]['amount'] === 13000 && $fake->payloads[0]['channels'] === ['card', 'mobile_money'], 'Gateway receives GHS minor units with card and mobile money checkout');
    check($service->start($orders[0]['reference'], $userIds[0]) === $url && count($fake->payloads) === 1, 'Repeated start reuses one payment reference and checkout URL');
    check(rejected(fn() => $service->start($orders[0]['reference'], $userIds[1])), 'Another customer cannot initialize the order payment');
    check(rejected(fn() => $service->verify($reference, $userIds[1])) && $fake->verifyCalls === 0, 'Another customer cannot query gateway verification for this payment');
    $good = ['reference' => $reference, 'domain' => 'test', 'currency' => 'GHS', 'amount' => 13000, 'customer' => ['email' => $payment['email']], 'status' => 'success', 'id' => 100001];
    foreach ([['amount' => 1], ['amount' => '13000'], ['currency' => 'NGN'], ['domain' => 'live'], ['reference' => 'wrong'], ['customer' => ['email' => 'wrong@example.test']]] as $bad) {
        $fake->responses[$reference] = array_replace($good, $bad);
        check(rejected(fn() => $service->verify($reference, $userIds[0])) && $repository->byReference($reference)['state'] === 'pending', 'Mismatched verified fields cannot mark a payment successful');
    }
    $fake->responses[$reference] = array_replace($good, ['status' => 'failed']);
    check($service->verify($reference)['state'] === 'pending', 'Failed gateway transaction does not mark the order paid');
    $stage = 'finalizing verified fake payment';
    $fake->responses[$reference] = $good;
    check($service->verify($reference)['state'] === 'success', 'Matching test transaction becomes successful');
    $query = $db->prepare('SELECT status FROM estelley.orders WHERE id = ?'); $query->execute([$orders[0]['id']]);
    check($query->fetchColumn() === 'paid', 'Verified success updates the order in the same transaction');
    $query->closeCursor();
    $calls = $fake->verifyCalls; $service->verify($reference);
    check($fake->verifyCalls === $calls, 'Repeated verified callback is idempotent');
    $service->start($orders[1]['reference'], $userIds[0]); $late = $repository->forOrder($orders[1]['id']);
    $cancel = $db->prepare("UPDATE estelley.orders SET status = 'cancelled' WHERE id = ?"); $cancel->execute([$orders[1]['id']]);
    $fake->responses[$late['reference']] = array_replace($good, ['reference' => $late['reference'], 'id' => 100002]);
    check($service->verify($late['reference'])['state'] === 'review', 'Payment after cancellation is recorded for review');
    $query->execute([$orders[1]['id']]); check($query->fetchColumn() === 'cancelled', 'Late payment does not silently revive cancelled stock reservation'); $query->closeCursor();
    $expire = $db->prepare('UPDATE estelley.orders SET expires_at = :time WHERE id = :id'); $expire->execute(['time' => time() - 1, 'id' => $orders[2]['id']]);
    check(rejected(fn() => $service->start($orders[2]['reference'], $userIds[0])), 'Expired order cannot start a payment');
    $service->start($orders[4]['reference'], $userIds[0]); $duplicateReceipt = $repository->forOrder($orders[4]['id']);
    $fake->responses[$duplicateReceipt['reference']] = array_replace($good, ['reference' => $duplicateReceipt['reference']]);
    try { $service->verify($duplicateReceipt['reference']); throw new RuntimeException('Duplicate gateway receipt was accepted.'); }
    catch (PDOException $error) { check($repository->byReference($duplicateReceipt['reference'])['state'] === 'pending', 'One gateway receipt cannot pay two orders; failed update rolls back'); }
    $service->start($orders[5]['reference'], $userIds[0]);
    $mobilePayment = $repository->forOrder($orders[5]['id']);
    $fake->responses[$mobilePayment['reference']] = array_replace($good, ['reference' => $mobilePayment['reference'], 'id' => 100003, 'channel' => 'mobile_money']);
    check($service->verify($mobilePayment['reference'], $userIds[0])['state'] === 'success', 'Verified mobile money test receipt completes payment');
    $query->execute([$orders[5]['id']]);
    check($query->fetchColumn() === 'paid', 'Verified mobile money receipt marks its order paid');
    $query->closeCursor();
    $fake->failInitialize = true;
    try { $service->start($orders[3]['reference'], $userIds[0]); throw new RuntimeException('Simulated timeout not raised.'); }
    catch (RuntimeException $error) { check($error->getMessage() === 'Simulated gateway timeout.' && $repository->forOrder($orders[3]['id'])['state'] === 'initializing', 'Uncertain initialization retains its reference for reconciliation'); }
    $fake->failInitialize = false;
    check(rejected(fn() => $service->start($orders[3]['reference'], $userIds[0])), 'Uncertain attempt cannot silently create a second payment');
    check(PaystackClient::checkoutUrl('https://checkout.paystack.com/test') && !PaystackClient::checkoutUrl('https://checkout.paystack.com.evil.test/test')
        && !PaystackClient::checkoutUrl('http://checkout.paystack.com/test') && !PaystackClient::checkoutUrl("https://checkout.paystack.com/test\r\nX-Test: yes"), 'Checkout redirects accept only safe HTTPS Paystack URLs');
    try { new PaystackClient('sk_live_fictional-key'); throw new RuntimeException('Live key was accepted.'); }
    catch (RuntimeException $error) { check($error->getMessage() === 'Configure a Paystack test secret key.', 'Live API keys are rejected'); }
    $body = json_encode(['event' => 'charge.success', 'data' => ['domain' => 'test', 'reference' => $reference]], JSON_THROW_ON_ERROR);
    $testKey = 'sk_test_fictional-local-key'; $secret = 'whsec_fictional-signing-key'; $now = time();
    $legacy = hash_hmac('sha512', $body, $testKey);
    check(PaystackWebhook::valid($body, null, $legacy, $testKey, ''), 'Legacy webhook signature validates raw body');
    check(!PaystackWebhook::valid($body . ' ', null, $legacy, $testKey, '') && !PaystackWebhook::valid($body, null, str_repeat('0', 128), $testKey, ''), 'Altered body and forged legacy signature are rejected');
    $modern = 't=' . $now . ',v1=whk_test:' . hash_hmac('sha512', $now . '.' . $body, $secret);
    check(PaystackWebhook::valid($body, $modern, null, $testKey, $secret, $now), 'Timestamped webhook signature validates');
    check(!PaystackWebhook::valid($body, $modern, $legacy, $testKey, $secret, $now + 301), 'Expired modern signature is rejected without legacy downgrade');
    check(!PaystackWebhook::valid($body, $modern, $legacy, $testKey, '', $now), 'Modern header cannot bypass missing signing-secret configuration');
    PaystackWebhook::queue($body, $repository); PaystackWebhook::queue($body, $repository);
    $count = $db->prepare('SELECT COUNT(*) FROM estelley.payment_events WHERE payment_reference = ?'); $count->execute([$reference]);
    check((int)$count->fetchColumn() === 1, 'Duplicate signed event creates only one queued receipt'); $count->closeCursor();
    $service->verify($reference);
    $processed = $db->prepare('SELECT processed FROM estelley.payment_events WHERE payment_reference = ?'); $processed->execute([$reference]);
    check((bool)$processed->fetchColumn(), 'Already verified event is acknowledged idempotently'); $processed->closeCursor();
    $_SESSION['user_id'] = $userIds[0];
    $controller = new PaymentController($db, $fake); $router = new Router(); $router->add('POST', '/payments/start', [$controller, 'start']);
    $_POST = ['order_reference' => $orders[2]['reference']]; rendered(fn() => $router->dispatch('POST', '/payments/start'));
    check(http_response_code() === 403 && $repository->forOrder($orders[2]['id']) === null, 'Payment initialization form requires CSRF');
    $_SESSION['user_id'] = $userIds[1]; $_GET = ['reference' => $reference]; rendered(fn() => $controller->callback());
    check(http_response_code() === 404, 'Callback hides another customer payment');
    echo "Completed {$checks} payment checks on " . ($postgres ? 'PostgreSQL' : 'isolated SQLite') . ". Fake gateway only; no Paystack API call made.\n";
} catch (Throwable $error) {
    $failed = true; if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, $error instanceof PDOException ? 'Payment test failed during ' . $stage . ': ' . safeDatabaseError($error) . ".\n" : $error->getMessage() . "\n");
} finally {
    if (isset($db) && $userIds) {
        try {
            $db->beginTransaction();
            foreach ($userIds as $id) {
                foreach (['DELETE FROM estelley.payment_events WHERE payment_reference IN (SELECT p.reference FROM estelley.payments p JOIN estelley.orders o ON o.id = p.order_id WHERE o.user_id = ?)',
                    'DELETE FROM estelley.payments WHERE order_id IN (SELECT id FROM estelley.orders WHERE user_id = ?)', 'DELETE FROM estelley.orders WHERE user_id = ?', 'DELETE FROM estelley.users WHERE id = ?'] as $sql) {
                    $cleanup = $db->prepare($sql); $cleanup->execute([$id]);
                }
            }
            $db->commit(); echo "Fictional payment fixtures removed.\n";
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack(); $failed = true;
            fwrite(STDERR, 'Payment fixture cleanup failed: ' . ($error instanceof PDOException ? safeDatabaseError($error) : get_class($error)) . ".\n");
            fwrite(STDERR, 'Retained fictional user IDs from this run: ' . implode(', ', $userIds) . ". Inspect before retrying.\n");
        }
    }
    $_SESSION = []; session_destroy(); ob_end_flush();
}
exit($failed ? 1 : 0);
