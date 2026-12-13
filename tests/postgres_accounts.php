<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: test: try the account queries on PostgreSQL, then undo the test rows.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
use App\Core\{Config, Database};
use App\Models\{UserRepository, RateLimiter};
if (!in_array(Config::get('APP_ENV'), ['local', 'testing'], true)) {
    fwrite(STDERR, "Use a development database for this test.\n");
    exit(1);
}
try {
    $db = Database::connect();
    $db->beginTransaction();
    $users = new UserRepository($db);
    $tag = bin2hex(random_bytes(12));
    $email = 'integration-' . $tag . '@example.test';
    $password = bin2hex(random_bytes(16));
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $user = $users->createCustomer('Fictional test account', $email, $hash);
    if (!$user || $user['role'] !== 'customer'
        || !password_verify($password, $users->byEmail($email)['password_hash'])
        || $users->byId((int)$user['id'])['email'] !== $email
        || $users->createCustomer('Duplicate', $email, $hash) !== null
        || $users->byEmail("' OR 1=1 --") !== null) {
        throw new RuntimeException('Account query check failed.');
    }
    $limits = new RateLimiter($db, Config::get('APP_KEY'));
    // A fixed time keeps both attempts in the same counter window.
    $now = time();
    if (!$limits->allow('integration:' . $tag, 1, 900, $now)
        || $limits->allow('integration:' . $tag, 1, 900, $now)) {
        throw new RuntimeException('Attempt counter check failed.');
    }
    $db->rollBack();
    echo "PASS: PostgreSQL account creation, lookup, password hash, duplicate prevention, SQL parameters and attempt limits.\n";
    echo "Test rows rolled back. Gaps in generated IDs are normal.\n";
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    // Do not print the raw exception: it can include private connection details.
    fwrite(STDERR, "PostgreSQL account test failed (" . get_class($error) . "). Check the connection and apply migrations first.\n");
    exit(1);
}
