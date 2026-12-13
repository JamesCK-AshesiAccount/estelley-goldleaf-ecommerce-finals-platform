<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\ValidationException;
use App\Models\OrderRepository;
use PDO;

// I used AI explanations and suggestions to help with this part: cancellation and expiry restore each reservation at most once.
final class ReservationService
{
    public function __construct(private readonly PDO $db) {}

    public function cancel(string $reference, int $userId): void
    {
        $query = $this->db->prepare('SELECT id FROM estelley.orders WHERE reference = :reference AND user_id = :user');
        $query->execute(['reference' => $reference, 'user' => $userId]);
        $id = $query->fetchColumn();
        if (!$id) throw new ValidationException(['form' => 'Order not found.']);
        $this->release((int)$id, false);
    }

    public function expire(?int $onlyOrderId = null, ?int $onlyUserId = null): int
    {
        $sql = "SELECT id FROM estelley.orders WHERE status = 'awaiting_payment' AND expires_at <= :now";
        $parameters = ['now' => time()];
        if ($onlyOrderId !== null) { $sql .= ' AND id = :id'; $parameters['id'] = $onlyOrderId; }
        if ($onlyUserId !== null) { $sql .= ' AND user_id = :user'; $parameters['user'] = $onlyUserId; }
        $query = $this->db->prepare($sql . ' ORDER BY id LIMIT 100');
        $query->execute($parameters);
        $ids = $query->fetchAll(PDO::FETCH_COLUMN);
        $released = 0;
        foreach ($ids as $id) if ($this->release((int)$id, true)) ++$released;
        return $released;
    }

    private function release(int $orderId, bool $expiry): bool
    {
        $model = new OrderRepository($this->db);
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT status, expires_at FROM estelley.orders WHERE id = :id' . $model->lock());
            $query->execute(['id' => $orderId]);
            $order = $query->fetch();
            if (!$order || $order['status'] !== 'awaiting_payment' || ($expiry && (int)$order['expires_at'] > time())) {
                $this->db->commit(); return false;
            }
            $items = $model->items($orderId);
            // Lock products in the same order used by checkout.
            $model->lockedProducts(array_map(fn(array $item) => (int)$item['product_id'], $items));
            $restore = $this->db->prepare('UPDATE estelley.products SET stock_quantity = stock_quantity + :quantity WHERE id = :id');
            foreach ($items as $item) $restore->execute(['quantity' => $item['quantity'], 'id' => $item['product_id']]);
            $query = $this->db->prepare('UPDATE estelley.orders SET status = :status WHERE id = :id');
            $query->execute(['status' => $expiry ? 'expired' : 'cancelled', 'id' => $orderId]);
            $this->db->commit(); return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
