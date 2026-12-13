<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: cleanup task. Run every minute on the eventual host.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
try {
    $count = (new App\Services\ReservationService(App\Core\Database::connect()))->expire();
    echo 'Expired reservations released: ' . $count . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Reservation cleanup failed (' . get_class($error) . "). Check database setup.\n");
    exit(1);
}
