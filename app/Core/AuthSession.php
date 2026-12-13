<?php
declare(strict_types=1);
namespace App\Core;

/** I used AI explanations and suggestions to help with this part: session lifecycle. Store identity only; reload roles from the database. */
final class AuthSession
{
    public const IDLE_SECONDS = 1800;
    public const MAX_SECONDS = 28800;

    public static function login(int $userId): void
    {
        $cart = SessionCart::items();
        if (!session_regenerate_id(true)) throw new \RuntimeException('Session renewal failed.');
        $_SESSION = ['user_id' => $userId, 'authenticated_at' => time(), 'last_activity' => time(), 'cart' => $cart];
    }

    public static function expired(array $session, int $now): bool
    {
        return !is_int($session['authenticated_at'] ?? null)
            || !is_int($session['last_activity'] ?? null)
            || $now - $session['last_activity'] >= self::IDLE_SECONDS
            || $now - $session['authenticated_at'] >= self::MAX_SECONDS
            || $session['last_activity'] > $now || $session['authenticated_at'] > $now;
    }

    public static function enforceTimeout(): void
    {
        if (!isset($_SESSION['user_id'])) return;
        if (self::expired($_SESSION, time())) {
            self::forget();
            $_SESSION['notice'] = 'Your session expired. Please sign in again.';
            return;
        }
        $_SESSION['last_activity'] = time();
    }

    public static function forget(): void
    {
        $_SESSION = [];
        if (!session_regenerate_id(true)) throw new \RuntimeException('Session renewal failed.');
    }
}
