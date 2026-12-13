<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: seed: explicit demonstration services, without inventing operating staff.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/bootstrap.php';
if (!in_array(App\Core\Config::get('APP_ENV'),['local','testing'],true)) { fwrite(STDERR,"Development seed only.\n"); exit(1); }
try {
    $db=App\Core\Database::connect(); $db->beginTransaction();
    $db->exec(file_get_contents(dirname(__DIR__).'/database/seeds/demo_services.sql')); $db->commit();
    echo "Four demonstration care services and tier fees are ready. Existing records were not overwritten.\n";
} catch (Throwable $error) { if (isset($db)&&$db->inTransaction()) $db->rollBack(); fwrite(STDERR,"Service seed failed. Apply migration 006 and check connection settings.\n"); exit(1); }
