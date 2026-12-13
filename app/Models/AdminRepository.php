<?php
declare(strict_types=1);
namespace App\Models;
use PDO;

// I used AI explanations and suggestions to help with this part: read models for the administrator's view of the business.
final class AdminRepository
{
    public function __construct(private readonly PDO $db) {}
    public function products(): array
    {
        return $this->db->query('SELECT p.*, c.name AS category_name FROM estelley.products p JOIN estelley.categories c ON c.id = p.category_id ORDER BY p.id DESC LIMIT 200')->fetchAll();
    }
    public function categories(): array { return $this->db->query('SELECT * FROM estelley.categories ORDER BY name')->fetchAll(); }
    public function product(int $id): ?array
    {
        $query = $this->db->prepare('SELECT * FROM estelley.products WHERE id = ?'); $query->execute([$id]); return $query->fetch() ?: null;
    }
    public function movements(int $id): array
    {
        $query = $this->db->prepare('SELECT quantity_change, resulting_quantity, reason, created_at FROM estelley.inventory_movements WHERE product_id = ? ORDER BY id DESC LIMIT 20');
        $query->execute([$id]); return $query->fetchAll();
    }
    public function dashboard(): array
    {
        // Do not join order_items into this sum: that would repeat each order total.
        $sales = $this->db->query("SELECT COUNT(*) AS paid_orders, COALESCE(SUM(o.total_minor),0) AS revenue,
            COALESCE(SUM(CASE WHEN o.kind='product' THEN o.subtotal_minor ELSE 0 END),0) AS product_revenue,
            COALESCE(SUM(CASE WHEN o.kind<>'product' THEN o.total_minor ELSE 0 END),0) AS care_revenue,
            COALESCE(SUM(o.delivery_fee_minor),0) AS delivery_revenue
            FROM estelley.orders o JOIN estelley.payments p ON p.order_id = o.id WHERE o.status = 'paid' AND p.state = 'success' AND o.is_demo = true")->fetch();
        $sales['units'] = (int)$this->db->query("SELECT COALESCE(SUM(i.quantity),0) FROM estelley.order_items i
            JOIN estelley.orders o ON o.id = i.order_id JOIN estelley.payments p ON p.order_id = o.id
            WHERE o.status = 'paid' AND p.state = 'success' AND o.is_demo = true")->fetchColumn();
        $sales['awaiting'] = (int)$this->db->query("SELECT COUNT(*) FROM estelley.orders WHERE status = 'awaiting_payment' AND is_demo = true")->fetchColumn();
        $sales['review'] = (int)$this->db->query("SELECT COUNT(*) FROM estelley.payments WHERE state = 'review'")->fetchColumn();
        $sales['low_stock'] = (int)$this->db->query('SELECT COUNT(*) FROM estelley.products WHERE active = true AND stock_quantity <= 5')->fetchColumn();
        return $sales;
    }
    public function orders(string $status = ''): array
    {
        $sql = 'SELECT o.id, o.reference, o.status, o.fulfillment_status, o.total_minor, o.recipient_name, o.created_at, p.state AS payment_state FROM estelley.orders o LEFT JOIN estelley.payments p ON p.order_id = o.id';
        $values = [];
        if ($status !== '') { $sql .= ' WHERE o.status = :status'; $values['status'] = $status; }
        $query = $this->db->prepare($sql . ' ORDER BY o.id DESC LIMIT 100'); $query->execute($values); return $query->fetchAll();
    }
    public function verifiedSales(): array
    {
        return $this->db->query("SELECT o.reference, o.total_minor, p.state AS payment_state FROM estelley.orders o JOIN estelley.payments p ON p.order_id=o.id
            WHERE o.status='paid' AND p.state='success' AND o.is_demo=true ORDER BY o.id DESC LIMIT 10")->fetchAll();
    }
    public function soldItems(): array
    {
        // Show current catalogue names, but calculate sales from the saved order lines.
        return $this->db->query("SELECT i.product_id, product.name AS product_name, product.sku,
            SUM(i.quantity) AS units_sold, COUNT(DISTINCT i.order_id) AS paid_orders,
            SUM(i.line_total_minor) AS sales_minor, MAX(o.created_at) AS last_sale
            FROM estelley.order_items i JOIN estelley.orders o ON o.id=i.order_id
            JOIN estelley.payments p ON p.order_id=o.id JOIN estelley.products product ON product.id=i.product_id
            WHERE o.status='paid' AND p.state='success' AND o.is_demo=true AND o.kind='product'
            GROUP BY i.product_id, product.name, product.sku
            ORDER BY units_sold DESC, sales_minor DESC, i.product_id ASC LIMIT 100")->fetchAll();
    }
    public function order(string $reference): ?array
    {
        $query = $this->db->prepare('SELECT o.*, p.state AS payment_state FROM estelley.orders o LEFT JOIN estelley.payments p ON p.order_id = o.id WHERE o.reference = :reference');
        $query->execute(['reference' => $reference]); return $query->fetch() ?: null;
    }
}
