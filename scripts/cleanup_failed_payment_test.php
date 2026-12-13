<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: targeted repair. IDs 6 and 7 came from my read-only status output.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__) . '/tests/support/PaymentFixtureCleanup.php';
if (!in_array(App\Core\Config::get('APP_ENV'), ['local', 'testing'], true)) { fwrite(STDERR, "Development repair only.\n"); exit(1); }
try {
    $result = PaymentFixtureCleanup::run(App\Core\Database::connect(), [6, 7]);
    echo 'Inspected test fixtures removed: ' . $result['users'] . ' users and ' . $result['orders'] . " empty test orders.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error instanceof PDOException ? "Cleanup database operation failed. Nothing committed; inspect before retrying.\n" : $error->getMessage() . " Nothing committed.\n");
    exit(1);
}
