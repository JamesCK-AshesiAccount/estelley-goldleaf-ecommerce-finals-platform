<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: guard checks: unrelated accounts and orders must survive repair.
require __DIR__ . '/support/PaymentFixtureCleanup.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec("ATTACH DATABASE ':memory:' AS estelley");
$db->exec('CREATE TABLE estelley.users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, role TEXT)');
$db->exec('CREATE TABLE estelley.orders (id INTEGER PRIMARY KEY, user_id INTEGER, recipient_name TEXT, address TEXT, phone TEXT, city TEXT, region TEXT, delivery_notes TEXT, status TEXT, is_demo BOOLEAN, currency TEXT, subtotal_minor INTEGER, delivery_fee_minor INTEGER, total_minor INTEGER)');
$db->exec('CREATE TABLE estelley.order_items (order_id INTEGER)');
$db->exec("INSERT INTO estelley.users VALUES (1, 'Unrelated customer', 'fictional@example.test', 'customer'), (6, 'Fictional payment tester', 'payment-test-abcdef123456-0@example.test', 'customer'), (7, 'Fictional payment tester', 'payment-test-abcdef123456-1@example.test', 'customer')");
$db->exec("INSERT INTO estelley.orders VALUES (1, 6, 'Fictional recipient', 'Fictional test address', '0200000000', 'Accra', 'Greater Accra', '', 'awaiting_payment', true, 'GHS', 10000, 3000, 13000)");
function blocked(PDO $db, array $ids): bool { try { PaymentFixtureCleanup::run($db, $ids); } catch (RuntimeException $error) { return true; } return false; }
if (!blocked($db, [1])) throw new RuntimeException('Unrelated user was not protected.');
$db->exec('INSERT INTO estelley.order_items VALUES (1)');
if (!blocked($db, [6,7]) || (int)$db->query('SELECT COUNT(*) FROM estelley.users')->fetchColumn() !== 3) throw new RuntimeException('Nonempty order guard or rollback failed.');
$db->exec('DELETE FROM estelley.order_items');
$db->exec('CREATE TABLE estelley.payments (order_id INTEGER)');
$db->exec('INSERT INTO estelley.payments VALUES (1)');
if (!blocked($db, [6,7])) throw new RuntimeException('Payment guard failed.');
$db->exec('DELETE FROM estelley.payments');
$result = PaymentFixtureCleanup::run($db, [6,7]);
if ($result !== ['users' => 2, 'orders' => 1] || (int)$db->query('SELECT COUNT(*) FROM estelley.users WHERE id = 1')->fetchColumn() !== 1) throw new RuntimeException('Targeted removal failed.');
if (PaymentFixtureCleanup::run($db, [6,7]) !== ['users' => 0, 'orders' => 0]) throw new RuntimeException('Repeated repair was not harmless.');
echo "PASS: repair protects unrelated accounts, order items and payments; removes only validated fixtures; repeat is harmless.\n";
