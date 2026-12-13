<?php
declare(strict_types=1);
ob_start(); // Keep CLI progress output from interfering with HTTP header checks.
/** I used AI explanations and suggestions to help with this part: checks exercise security boundaries, not business completion. */
require dirname(__DIR__) . '/bootstrap.php';
use App\Core\Security;
use App\Core\Router;
function check(bool $condition, string $label): void {
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    echo 'PASS: ' . $label . PHP_EOL;
}
$_SESSION = [];
check(Security::escape('<script>"&') === '&lt;script&gt;&quot;&amp;', 'HTML output is escaped');
check(!Security::validCsrf(null), 'Missing CSRF token is rejected');
$token = Security::csrfToken();
check(strlen($token) === 64 && Security::validCsrf($token), 'Generated CSRF token validates');
check(!Security::validCsrf(['bad']) && !Security::validCsrf(str_repeat('x', 64)), 'Malformed and forged tokens are rejected');
$router = new Router();
$called = false;
$router->add('POST', '/change', function () use (&$called) { $called = true; });
$_POST = [];
ob_start(); $router->dispatch('POST', '/change'); ob_end_clean();
check(http_response_code() === 403 && !$called, 'Forged POST never reaches handler');
$_POST['_token'] = $token;
$router->dispatch('POST', '/change');
check($called, 'Valid POST reaches handler');
ob_start(); $router->dispatch('GET', '/change'); ob_end_clean();
check(http_response_code() === 405, 'Wrong HTTP method is rejected');
ob_start(); $router->dispatch('GET', '/../../.env'); ob_end_clean();
check(http_response_code() === 404, 'Unknown path cannot include a server file');
ob_end_flush();
