<?php
declare(strict_types=1);
/** I used AI explanations and suggestions to help with this part: integration checks. SQLite is isolated test infrastructure only.
 * PostgreSQL migration syntax and live Supabase connectivity require separate checks.
 */
ob_start();
require dirname(__DIR__) . '/bootstrap.php';
use App\Core\{AuthSession, Security, ValidationException, Router, Config};
use App\Models\{UserRepository, RateLimiter};
use App\Services\AuthService;
use App\Controllers\AuthController;

$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    ++$checks;
    echo 'PASS: ' . $label . PHP_EOL;
}
function invalid(callable $action): array {
    try { $action(); } catch (ValidationException $error) { return $error->errors; }
    throw new RuntimeException('Expected rejection, but operation succeeded.');
}
function rendered(callable $action): string {
    ob_start();
    $action();
    return ob_get_clean();
}

session_save_path(sys_get_temp_dir());
Security::startSession();
try {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec("ATTACH DATABASE ':memory:' AS estelley");
    $db->exec("CREATE TABLE estelley.users (
        id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'customer' CHECK(role IN ('customer','admin')),
        status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active','disabled')),
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, CHECK(email = lower(email)))");
    $db->exec('CREATE TABLE estelley.auth_rate_limits (bucket_key TEXT PRIMARY KEY, window_started INTEGER NOT NULL, attempts INTEGER NOT NULL CHECK(attempts > 0))');
    $users = new UserRepository($db);
    $limits = new RateLimiter($db, str_repeat('test-only-key-', 4));
    $service = new AuthService($users, $limits);
    $input = ['name' => '<script>alert(1)</script>', 'email' => 'DEMO@example.test', 'password' => 'A fictional passphrase 42!', 'password_confirmation' => 'A fictional passphrase 42!', 'role' => 'admin'];

    $account = $service->register($input, '192.0.2.1');
    check($account['email'] === 'demo@example.test' && $account['role'] === 'customer', 'Email normalisation and server-assigned customer role');
    $stored = $users->byEmail('demo@example.test');
    check($stored['password_hash'] !== $input['password'] && password_verify($input['password'], $stored['password_hash']), 'Stored value is a verifiable hash, never the original password');
    check(!isset($account['password_hash']) && !isset($users->byId((int)$account['id'])['password_hash']), 'Public account records exclude password hashes');
    invalid(fn() => $service->register($input, '192.0.2.1'));
    check((int)$db->query('SELECT COUNT(*) FROM estelley.users')->fetchColumn() === 1, 'Duplicate email does not create a second account');
    $bad = array_replace($input, ['password_confirmation' => 'different']);
    check(isset(AuthService::registrationErrors($bad)['password_confirmation']), 'Mismatched password confirmation is rejected');
    foreach (['fictional password 42!' => 'Missing capital letter', 'A fictional password 42' => 'Missing special character', 'Abc12!' => 'Password shorter than 12 characters'] as $password => $label) {
        $bad = array_replace($input, ['password' => $password, 'password_confirmation' => $password]);
        check(isset(AuthService::registrationErrors($bad)['password']), $label . ' is rejected');
    }
    foreach (['%', '^', '&', '*', '!', '@'] as $symbol) {
        $password = 'Abcdefghij2' . $symbol;
        check(!AuthService::registrationErrors(array_replace($input, ['password' => $password, 'password_confirmation' => $password])), '12-character password with capital and ' . $symbol . ' is accepted');
    }
    foreach (['short', str_repeat('a', 73), str_repeat('é', 37), "validlongpassword\0tail"] as $password) {
        $bad = array_replace($input, ['password' => $password, 'password_confirmation' => $password]);
        check(isset(AuthService::registrationErrors($bad)['password']), 'Unsafe password length or null byte is rejected');
    }
    check(isset(AuthService::registrationErrors(array_replace($input, ['email' => ["' OR 1=1 --"]]))['email']), 'Array-valued email input is rejected without a type error');
    check($users->byEmail("' OR 1=1 --") === null, 'SQL injection text remains a query value');
    $loggedIn = $service->authenticate(['email' => 'DEMO@example.test', 'password' => $input['password']], '192.0.2.2');
    check((int)$loggedIn['id'] === (int)$account['id'] && !isset($loggedIn['password_hash']), 'Valid credentials authenticate without leaking a hash');
    $wrong = invalid(fn() => $service->authenticate(['email' => 'demo@example.test', 'password' => 'wrong'], '192.0.2.2'));
    $missing = invalid(fn() => $service->authenticate(['email' => 'absent@example.test', 'password' => 'wrong'], '192.0.2.2'));
    check($wrong === $missing, 'Unknown account and wrong password return the same error');
    check($limits->allow('atomic-test', 2, 900, 9000) && $limits->allow('atomic-test', 2, 900, 9001)
        && !$limits->allow('atomic-test', 2, 900, 9002), 'Shared counter blocks attempts beyond the limit');
    check($limits->allow('atomic-test', 2, 900, 9900), 'Rate counter resets in a new window');
    check($db->query("SELECT bucket_key FROM estelley.auth_rate_limits WHERE bucket_key = 'atomic-test'")->fetchColumn() === false, 'Rate table stores keyed fingerprints instead of raw identities');
    for ($i = 0; $i < 10; ++$i) invalid(fn() => $service->authenticate(['email' => 'blocked@example.test', 'password' => 'wrong'], '192.0.2.3'));
    $blocked = invalid(fn() => $service->authenticate(['email' => 'blocked@example.test', 'password' => 'wrong'], '192.0.2.4'));
    check(isset($blocked['rate_limit']), 'Email limit persists across different IP addresses');

    $controller = new AuthController($db);
    $router = new Router();
    $router->add('POST', '/register', [$controller, 'register']);
    $_POST = $input;
    rendered(fn() => $router->dispatch('POST', '/register'));
    check(http_response_code() === 403 && (int)$db->query('SELECT COUNT(*) FROM estelley.users')->fetchColumn() === 1, 'CSRF blocks registration before account creation');

    $_SERVER['REMOTE_ADDR'] = '192.0.2.5';
    $_POST = ['name' => '<img src=x onerror=alert(1)>', 'email' => 'bad', '_token' => Security::csrfToken()];
    $page = rendered(fn() => $router->dispatch('POST', '/register'));
    check(http_response_code() === 422 && str_contains($page, '&lt;img') && !str_contains($page, '<img src=x'), 'Validation rerenders escaped input with status 422');
    $page = rendered(fn() => $controller->registerForm());
    check(str_contains($page, 'name="_token"') && !str_contains($page, 'value="' . $input['password'] . '"'), 'Form includes CSRF and never repopulates a password');
    $_SESSION['after_login'] = '/care/request';
    $_SESSION['care_selection'] = ['service_slug' => 'elderly-care'];
    $_POST = array_replace($input, ['email' => 'new-registration@example.test', '_token' => Security::csrfToken()]);
    rendered(fn() => $router->dispatch('POST', '/register'));
    check(http_response_code() === 303 && !isset($_SESSION['user_id']) && isset($_SESSION['notice']), 'Registration requires a separate sign-in instead of authenticating automatically');
    check($_SESSION['after_login'] === '/care/request' && isset($_SESSION['care_selection']), 'Registration preserves the pending care destination');
    $sessionBefore = session_id();
    $csrfBefore = Security::csrfToken();
    $_POST = ['email' => 'demo@example.test', 'password' => $input['password']];
    rendered(fn() => $controller->login());
    check(session_id() !== $sessionBefore && $_SESSION['user_id'] === (int)$account['id'], 'Successful login rotates the session ID and stores identity');
    check(!isset($_SESSION['role']) && Security::csrfToken() !== $csrfBefore, 'Login renews CSRF and does not trust a cached session role');
    $page = rendered(fn() => $controller->dashboard());
    check(str_contains($page, '&lt;script&gt;') && !str_contains($page, '<script>alert'), 'Dashboard escapes the stored account name');
    check(str_contains($page, '← Back to shop') && str_contains($page, 'href="/cart"') && str_contains($page, 'href="/orders"'), 'Customer account offers back-to-shop, cart and orders navigation');
    check(\App\Services\AccountAccess::current($db)['role'] === 'customer', 'Account access reads the customer role');
    $db->exec("UPDATE estelley.users SET role = 'admin'");
    http_response_code(200);
    check(\App\Services\AccountAccess::current($db)['role'] === 'admin', 'Account access reads the current administrator role');
    $db->exec("UPDATE estelley.users SET role = 'customer'");
    check(\App\Services\AccountAccess::current($db)['role'] === 'customer', 'Role revocation is visible on the next account check');
    $db->exec("UPDATE estelley.users SET status = 'disabled'");
    $page = rendered(fn() => $controller->dashboard());
    check(!isset($_SESSION['user_id']) && $page === '', 'Disabled account loses its existing session access');
    $disabled = invalid(fn() => $service->authenticate(['email' => 'demo@example.test', 'password' => $input['password']], '192.0.2.6'));
    check($disabled === $wrong, 'Disabled account cannot authenticate');
    $db->exec("UPDATE estelley.users SET status = 'active'");
    AuthSession::login((int)$account['id']);
    $sessionBefore = session_id();
    rendered(fn() => $controller->logout());
    check(!isset($_SESSION['user_id']) && session_id() !== $sessionBefore, 'Logout removes identity and replaces the authenticated session');
    check(AuthSession::expired(['authenticated_at' => 100, 'last_activity' => 100], 1900), 'Idle timeout expires at 30 minutes');
    check(AuthSession::expired(['authenticated_at' => 100, 'last_activity' => 28899], 28900), 'Absolute timeout expires at eight hours despite recent activity');
    check(!AuthSession::expired(['authenticated_at' => 100, 'last_activity' => 101], 102), 'Active unexpired session remains valid');
    check(AuthSession::expired(['authenticated_at' => 300, 'last_activity' => 301], 100), 'Future or malformed session timestamps are rejected');
    AuthSession::login((int)$account['id']);
    $_SESSION['last_activity'] = time() - AuthSession::IDLE_SECONDS;
    AuthSession::enforceTimeout();
    check(!isset($_SESSION['user_id']) && isset($_SESSION['notice']), 'Timeout enforcement clears authentication and explains expiry');
    check($limits->prune(time() + 172800) > 0, 'Old limiter counters can be removed');
    echo "Completed {$checks} account checks using an isolated SQLite test database. PostgreSQL/Supabase not validated.\n";
} finally {
    $_SESSION = [];
    session_destroy();
    ob_end_flush();
}
