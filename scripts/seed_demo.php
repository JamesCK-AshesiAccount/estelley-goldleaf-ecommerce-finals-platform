<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: add clearly marked demo products to a development database only.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
use App\Core\{Config, Database};
if (!in_array(Config::get('APP_ENV'), ['local', 'testing'], true)) {
    fwrite(STDERR, "Demo data can only be added in a development environment.\n");
    exit(1);
}
try {
    $db = Database::connect();
    $db->beginTransaction();
    $db->exec('SELECT pg_advisory_xact_lock(442002)');
    $db->exec(file_get_contents(dirname(__DIR__) . '/database/seeds/demo_catalogue.sql'));
    $db->commit();
    echo "Demonstration categories and products added. Existing matching records were left unchanged. These are not confirmed prices or stock.\n";
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, "Demo data setup failed (" . get_class($error) . "). Apply the catalogue migration and verify the connection first.\n");
    exit(1);
}
