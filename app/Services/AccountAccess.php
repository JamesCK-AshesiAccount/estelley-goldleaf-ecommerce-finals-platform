<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\AuthSession;
use App\Models\UserRepository;
use PDO;

// I used AI explanations and suggestions to help with this part: shared account check for protected commerce pages.
final class AccountAccess
{
    public static function current(PDO $db): ?array
    {
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id)) return null;
        $user = (new UserRepository($db))->byId($id);
        if (!$user || $user['status'] !== 'active') { AuthSession::forget(); return null; }
        return $user;
    }
}
