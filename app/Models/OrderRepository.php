<?php
declare(strict_types=1);
namespace App\Models;
use PDO;

// I used AI explanations and suggestions to help with this part: order queries. Ownership belongs in the query, not just a hidden button.
final class OrderRepository
{
    public function __construct(private readonly PDO $db) {}
    public function lock(): string { return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' ? ' FOR UPDATE' : ''; }

    public function forCustomer(string $reference, int $userId): ?array
    {
        $query = $this->db->prepare('SELECT * FROM estelley.orders WHERE reference = :reference AND user_id = :user');
        $query->execute(['reference' => $reference, 'user' => $userId]);
        return $query->fetch() ?: null;
    }

    public function recent(int $userId): array
    {
        $query = $this->db->prepare('SELECT reference, status, total_minor, created_at FROM estelley.orders WHERE user_id = :user ORDER BY id DESC LIMIT 50');
        $query->execute(['user' => $userId]);
        return $query->fetchAll();
    }

    public function items(int $orderId): array
    {
        $query = $this->db->prepare('SELECT * FROM estelley.order_items WHERE order_id = :order ORDER BY product_id');
        $query->execute(['order' => $orderId]);
        return $query->fetchAll();
    }

    public function byKey(int $userId, string $key): ?array
    {
        $query = $this->db->prepare('SELECT * FROM estelley.orders WHERE user_id = :user AND checkout_key = :key');
        $query->execute(['user' => $userId, 'key' => $key]);
        return $query->fetch() ?: null;
    }

    public function customerActive(int $userId): bool
    {
        $sql = "SELECT id FROM estelley.users WHERE id = :id AND status = 'active'";
        if ($this->lock()) $sql .= ' FOR SHARE';
        $query = $this->db->prepare($sql);
        $query->execute(['id' => $userId]);
        return $query->fetchColumn() !== false;
    }

    public function create(int $userId, string $key, array $delivery, int $fee, int $expires): ?int
    {
        $query = $this->db->prepare("INSERT INTO estelley.orders
            (user_id, reference, checkout_key, recipient_name, phone, address, city, region, delivery_notes,
             subtotal_minor, delivery_fee_minor, total_minor, expires_at)
            VALUES (:user, :reference, :key, :recipient_name, :phone, :address, :city, :region, :delivery_notes, 0, :fee, :total, :expires)
            ON CONFLICT (user_id, checkout_key) DO NOTHING RETURNING id");
        $query->execute(array_merge($delivery, ['user' => $userId, 'reference' => 'eg-' . bin2hex(random_bytes(16)),
            'key' => $key, 'fee' => $fee, 'total' => $fee, 'expires' => $expires]));
        $id = $query->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    public function lockedProducts(array $ids): array
    {
        if (!$ids) return []; // Service orders have no physical stock rows to lock.
        sort($ids, SORT_NUMERIC);
        $sql = 'SELECT p.*, c.active AS category_active FROM estelley.products p JOIN estelley.categories c ON c.id = p.category_id
            WHERE p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY p.id';
        if ($this->lock()) $sql .= ' FOR UPDATE OF p';
        $query = $this->db->prepare($sql);
        $query->execute($ids);
        $products = [];
        foreach ($query->fetchAll() as $product) $products[(int)$product['id']] = $product;
        return $products;
    }

    public function addItem(int $orderId, array $product, int $quantity): void
    {
        $deduct = $this->db->prepare('UPDATE estelley.products SET stock_quantity = stock_quantity - :quantity WHERE id = :id AND stock_quantity >= :minimum');
        $deduct->execute(['quantity' => $quantity, 'id' => $product['id'], 'minimum' => $quantity]);
        if ($deduct->rowCount() !== 1) throw new \RuntimeException('Inventory reservation failed.');
        $insert = $this->db->prepare('INSERT INTO estelley.order_items (order_id, product_id, product_name, sku, quantity, unit_price_minor, line_total_minor)
            VALUES (:order, :product, :name, :sku, :quantity, :price, :total)');
        $insert->execute(['order' => $orderId, 'product' => $product['id'], 'name' => $product['name'], 'sku' => $product['sku'],
            'quantity' => $quantity, 'price' => $product['price_minor'], 'total' => (int)$product['price_minor'] * $quantity]);
    }

    public function finish(int $orderId, int $subtotal, int $total): void
    {
        $query = $this->db->prepare('UPDATE estelley.orders SET subtotal_minor = :subtotal, total_minor = :total WHERE id = :id');
        $query->execute(['subtotal' => $subtotal, 'total' => $total, 'id' => $orderId]);
    }
}
