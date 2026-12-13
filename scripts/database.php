<?php
declare(strict_types=1);
/** I used AI explanations and suggestions to help with this part: explicit CLI checks and versioned migrations. Never prints database secrets. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
use App\Core\Database;
use App\Core\Config;
use App\Models\RateLimiter;
$command = $argv[1] ?? 'check';
if (!in_array($command, ['check', 'status', 'migrate', 'prune-auth'], true)) {
    fwrite(STDERR, "Use: php scripts/database.php check|status|migrate|prune-auth\n");
    exit(1);
}
try {
    $db = Database::connect();
    if ($command === 'check') {
        if ((int)$db->query('SELECT 1')->fetchColumn() !== 1) throw new RuntimeException('Connection check failed.');
        echo "PostgreSQL connection succeeded.\n";
    } elseif ($command === 'status') {
        // Read-only inspection: no credentials or real customer information is printed.
        $present = [];
        $lookup = $db->prepare('SELECT to_regclass(:name)');
        foreach (['schema_migrations', 'users', 'categories', 'products', 'orders', 'order_items', 'payments', 'payment_events'] as $table) {
            $lookup->execute(['name' => 'estelley.' . $table]);
            $present[$table] = (bool)$lookup->fetchColumn();
            echo 'estelley.' . $table . ': ' . ($present[$table] ? 'present' : 'MISSING') . PHP_EOL;
        }
        if ($present['schema_migrations']) {
            foreach ($db->query('SELECT name FROM estelley.schema_migrations ORDER BY name')->fetchAll(PDO::FETCH_COLUMN) as $name) {
                if (preg_match('/^[0-9]{3}_[a-z_]+\.sql$/D', $name)) echo 'Applied migration: ' . $name . PHP_EOL;
            }
        }
        if ($present['users']) {
            $fixtures = $db->prepare('SELECT id FROM estelley.users WHERE name = :name AND email ~ :pattern ORDER BY id LIMIT 20');
            $fixtures->execute(['name' => 'Fictional payment tester', 'pattern' => '^payment-test-[a-f0-9]{12}-[01]@example[.]test$']);
            $ids = array_map('intval', $fixtures->fetchAll(PDO::FETCH_COLUMN));
            echo 'Retained fictional payment-test user IDs: ' . ($ids ? implode(', ', $ids) : 'none') . PHP_EOL;
        }
        echo "Read-only inspection complete. No rows were changed.\n";
    } elseif ($command === 'prune-auth') {
        $count = (new RateLimiter($db, Config::get('APP_KEY')))->prune();
        echo "Expired authentication counters removed: " . $count . "\n";
    } else {
        // A single transaction prevents partially installed schema and migration records.
        $db->beginTransaction();
        $db->exec("SELECT pg_advisory_xact_lock(442001)");
        $db->exec('CREATE SCHEMA IF NOT EXISTS estelley');
        $db->exec('REVOKE ALL ON SCHEMA estelley FROM PUBLIC');
        $db->exec('CREATE TABLE IF NOT EXISTS estelley.schema_migrations (name VARCHAR(160) PRIMARY KEY, applied_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $check = $db->prepare('SELECT name FROM estelley.schema_migrations WHERE name = :name');
        $record = $db->prepare('INSERT INTO estelley.schema_migrations (name) VALUES (:name)');
        $applied = [];
        foreach (glob(dirname(__DIR__) . '/database/migrations/*.sql') as $path) {
            $name = basename($path);
            $check->execute(['name' => $name]);
            if ($check->fetchColumn() !== false) continue;
            $db->exec(file_get_contents($path));
            $record->execute(['name' => $name]);
            $applied[] = $name;
        }
        $db->commit();
        echo $applied ? "Applied: " . implode(', ', $applied) . "\n" : "Database is up to date.\n";
    }
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    // Avoid echoing PDO exception messages, which may expose connection details.
    fwrite(STDERR, "Database operation failed (" . get_class($error) . "). Check private configuration, network access, certificate and migration setup. No successful operation is claimed.\n");
    exit(1);
}
