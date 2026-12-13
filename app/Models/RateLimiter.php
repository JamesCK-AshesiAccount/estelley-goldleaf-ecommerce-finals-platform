<?php
declare(strict_types=1);
namespace App\Models;
use PDO;

/** I used AI explanations and suggestions to help with this part: fixed-window limiter. The database upsert makes counting atomic. */
final class RateLimiter
{
    public function __construct(private readonly PDO $db, private readonly string $key)
    {
        if (strlen($key) < 32) throw new \RuntimeException('Application key is not configured.');
    }

    public function allow(string $identity, int $limit, int $seconds = 900, ?int $now = null): bool
    {
        $now ??= time();
        $window = intdiv($now, $seconds) * $seconds;
        $fingerprint = hash_hmac('sha256', $identity, $this->key);
        $statement = $this->db->prepare(
            'INSERT INTO estelley.auth_rate_limits (bucket_key, window_started, attempts)
             VALUES (:key, :window, 1)
             ON CONFLICT (bucket_key) DO UPDATE SET
                attempts = CASE WHEN auth_rate_limits.window_started = excluded.window_started
                                THEN auth_rate_limits.attempts + 1 ELSE 1 END,
                window_started = excluded.window_started
             RETURNING attempts'
        );
        $statement->execute(['key' => $fingerprint, 'window' => $window]);
        return (int)$statement->fetchColumn() <= $limit;
    }

    public function prune(?int $now = null): int
    {
        $statement = $this->db->prepare('DELETE FROM estelley.auth_rate_limits WHERE window_started < :cutoff');
        $statement->execute(['cutoff' => ($now ?? time()) - 86400]);
        return $statement->rowCount();
    }
}
