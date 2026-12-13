<?php
declare(strict_types=1);
namespace App\Models;
use PDO;

// I used AI explanations and suggestions to help with this part: care queries. Confirmation is derived from the verified payment ledger.
final class CareRepository
{
    public function __construct(private readonly PDO $db) {}
    public function services(): array { return $this->db->query('SELECT * FROM estelley.care_services WHERE active=true ORDER BY id')->fetchAll(); }
    public function prices(): array { return $this->db->query('SELECT * FROM estelley.care_prices')->fetchAll(); }
    private function select(): string
    {
        return "SELECT r.*, s.name AS service_name, o.reference AS order_reference, o.status AS order_status, p.state AS payment_state,
            CASE WHEN r.status='accepted' AND o.status='paid' AND p.state='success' THEN 'confirmed'
                 WHEN r.status='accepted' AND o.status IN ('cancelled','expired') THEN o.status ELSE r.status END AS display_status
            FROM estelley.care_requests r LEFT JOIN estelley.care_services s ON s.id=r.service_id
            LEFT JOIN estelley.orders o ON o.id=r.order_id LEFT JOIN estelley.payments p ON p.order_id=o.id";
    }
    public function forCustomer(int $userId): array
    {
        $query=$this->db->prepare($this->select().' WHERE r.user_id=:user ORDER BY r.id DESC LIMIT 100'); $query->execute(['user'=>$userId]); return $query->fetchAll();
    }
    public function all(): array { return $this->db->query($this->select().' ORDER BY r.id DESC LIMIT 100')->fetchAll(); }
    public function one(string $reference,?int $userId=null): ?array
    {
        $sql=$this->select().' WHERE r.reference=:reference'; $values=['reference'=>$reference];
        if ($userId!==null) { $sql.=' AND r.user_id=:user'; $values['user']=$userId; }
        $query=$this->db->prepare($sql); $query->execute($values); return $query->fetch()?:null;
    }
}
