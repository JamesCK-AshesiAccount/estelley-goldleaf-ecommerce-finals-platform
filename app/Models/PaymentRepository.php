<?php
declare(strict_types=1);
namespace App\Models;
use PDO;

// I used AI explanations and suggestions to help with this part: prepared payment lookups and minimal durable webhook receipts.
final class PaymentRepository
{
    public function __construct(private readonly PDO $db) {}
    public function lock(): string { return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' ? ' FOR UPDATE' : ''; }

    public function byReference(string $reference): ?array
    {
        $query = $this->db->prepare('SELECT p.*, o.user_id, o.reference AS order_reference FROM estelley.payments p JOIN estelley.orders o ON o.id = p.order_id WHERE p.reference = :reference');
        $query->execute(['reference' => $reference]); return $query->fetch() ?: null;
    }

    public function forOrder(int $orderId): ?array
    {
        $query = $this->db->prepare('SELECT * FROM estelley.payments WHERE order_id = :id'); $query->execute(['id' => $orderId]); return $query->fetch() ?: null;
    }

    public function queue(string $eventKey, string $reference): void
    {
        $query = $this->db->prepare('INSERT INTO estelley.payment_events (event_key, payment_reference, received_at) VALUES (:key, :reference, :time) ON CONFLICT (event_key) DO NOTHING');
        $query->execute(['key' => $eventKey, 'reference' => $reference, 'time' => time()]);
    }

    public function pending(): array
    {
        return $this->db->query("SELECT reference FROM estelley.payments WHERE state IN ('initializing', 'pending')
            OR reference IN (SELECT payment_reference FROM estelley.payment_events WHERE processed = false) ORDER BY id LIMIT 100")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function acknowledge(string $reference): void
    {
        $query = $this->db->prepare('UPDATE estelley.payment_events SET processed = true WHERE payment_reference = :reference'); $query->execute(['reference' => $reference]);
    }
}
