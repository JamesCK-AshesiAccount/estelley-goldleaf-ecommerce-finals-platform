<?php
declare(strict_types=1);
namespace App\Models;
use PDO;

/** I used AI explanations and suggestions to help with this part: account queries. Never accept role/status from registration input. */
final class UserRepository
{
    public function __construct(private readonly PDO $db) {}

    public function createCustomer(string $name, string $email, string $hash): ?array
    {
        $statement = $this->db->prepare(
            "INSERT INTO estelley.users (name, email, password_hash, role, status)
             VALUES (:name, :email, :hash, 'customer', 'active')
             ON CONFLICT (email) DO NOTHING
             RETURNING id, name, email, role, status, created_at"
        );
        $statement->execute(['name' => $name, 'email' => $email, 'hash' => $hash]);
        return $statement->fetch() ?: null;
    }

    public function byEmail(string $email): ?array
    {
        $statement = $this->db->prepare('SELECT id, name, email, password_hash, role, status FROM estelley.users WHERE email = :email');
        $statement->execute(['email' => $email]);
        return $statement->fetch() ?: null;
    }

    public function byId(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, name, email, role, status, created_at FROM estelley.users WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->fetch() ?: null;
    }

    public function updateHash(int $id, string $hash): void
    {
        $statement = $this->db->prepare('UPDATE estelley.users SET password_hash = :hash WHERE id = :id');
        $statement->execute(['hash' => $hash, 'id' => $id]);
    }
}
