<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: worker: recheck pending attempts and signed, queued success events.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
try {
    $db = App\Core\Database::connect();
    $repository = new App\Models\PaymentRepository($db);
    $service = new App\Services\PaymentService($db, new App\Services\PaystackClient());
    $checked = 0; $errors = 0;
    foreach ($repository->pending() as $reference) {
        try { $service->verify($reference); ++$checked; }
        catch (Throwable $error) { ++$errors; error_log('[Estelley] Reconciliation failed: ' . get_class($error)); }
    }
    echo 'Payment attempts checked: ' . $checked . '; requiring another check: ' . $errors . PHP_EOL;
    exit($errors ? 1 : 0);
} catch (Throwable $error) {
    fwrite(STDERR, 'Payment worker unavailable (' . get_class($error) . "). Check private test configuration and migration 004.\n");
    exit(1);
}
