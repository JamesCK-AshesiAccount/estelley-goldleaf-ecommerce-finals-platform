<?php
declare(strict_types=1);

// I used AI explanations and suggestions to help with this part: repair for known, inspected test IDs. Never clean by an email prefix alone.
final class PaymentFixtureCleanup
{
    public static function run(PDO $db, array $ids): array
    {
        foreach ($ids as $id) if (!is_int($id) || $id < 1) throw new RuntimeException('Invalid fixture ID.');
        $ids = array_values(array_unique($ids)); sort($ids);
        if (!$ids || count($ids) > 2) throw new RuntimeException('Inspect one failed two-user test run at a time.');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $lock = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' ? ' FOR UPDATE' : '';
        $db->beginTransaction();
        try {
            $query = $db->prepare('SELECT id, name, email, role FROM estelley.users WHERE id IN (' . $marks . ') ORDER BY id' . $lock);
            $query->execute($ids); $users = $query->fetchAll(); $query->closeCursor();
            $tags = [];
            foreach ($users as $user) {
                if ($user['name'] !== 'Fictional payment tester' || $user['role'] !== 'customer'
                    || !preg_match('/^payment-test-([a-f0-9]{12})-[01]@example[.]test$/D', $user['email'], $match)) throw new RuntimeException('Cleanup stopped: a requested user does not match the payment-test fixture.');
                $tags[$match[1]] = true;
            }
            if (count($tags) > 1) throw new RuntimeException('Cleanup stopped: IDs belong to different test runs.');
            $query = $db->prepare('SELECT * FROM estelley.orders WHERE user_id IN (' . $marks . ') ORDER BY id' . $lock);
            $query->execute($ids); $orders = $query->fetchAll(); $query->closeCursor();
            $paymentTable = self::exists($db, 'payments');
            foreach ($orders as $order) {
                if ($order['recipient_name'] !== 'Fictional recipient' || $order['address'] !== 'Fictional test address'
                    || $order['phone'] !== '0200000000' || $order['city'] !== 'Accra' || $order['region'] !== 'Greater Accra'
                    || $order['delivery_notes'] !== '' || $order['status'] !== 'awaiting_payment' || !$order['is_demo']
                    || $order['currency'] !== 'GHS' || (int)$order['subtotal_minor'] !== 10000 || (int)$order['delivery_fee_minor'] !== 3000
                    || (int)$order['total_minor'] !== 13000) throw new RuntimeException('Cleanup stopped: an order differs from the initial failed-test fixture.');
                $items = $db->prepare('SELECT COUNT(*) FROM estelley.order_items WHERE order_id = ?'); $items->execute([$order['id']]);
                if ((int)$items->fetchColumn() !== 0) throw new RuntimeException('Cleanup stopped: order items exist and need inspection.');
                $items->closeCursor();
                if ($paymentTable) {
                    $payments = $db->prepare('SELECT COUNT(*) FROM estelley.payments WHERE order_id = ?'); $payments->execute([$order['id']]);
                    if ((int)$payments->fetchColumn() !== 0) throw new RuntimeException('Cleanup stopped: a payment record exists.');
                    $payments->closeCursor();
                }
            }
            // All guards pass before any deletion. These fixture orders never reserved stock.
            $delete = $db->prepare('DELETE FROM estelley.orders WHERE user_id IN (' . $marks . ')'); $delete->execute($ids);
            $removedOrders = $delete->rowCount();
            $delete = $db->prepare('DELETE FROM estelley.users WHERE id IN (' . $marks . ')'); $delete->execute($ids);
            $removedUsers = $delete->rowCount();
            $db->commit();
            return ['users' => $removedUsers, 'orders' => $removedOrders];
        } catch (Throwable $error) { if ($db->inTransaction()) $db->rollBack(); throw $error; }
    }

    private static function exists(PDO $db, string $table): bool
    {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql') {
            $query = $db->prepare('SELECT to_regclass(:name)'); $query->execute(['name' => 'estelley.' . $table]);
        } else {
            $query = $db->prepare('SELECT name FROM estelley.sqlite_master WHERE type = :type AND name = :name'); $query->execute(['type' => 'table', 'name' => $table]);
        }
        return (bool)$query->fetchColumn();
    }
}
