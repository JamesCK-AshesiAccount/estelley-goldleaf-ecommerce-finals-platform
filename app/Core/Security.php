<?php
declare(strict_types=1);
namespace App\Core;

/** I used AI explanations and suggestions to help with this part: shared safeguards. Escape output at the HTML boundary. */
final class Security
{
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function validCsrf(mixed $token): bool
    {
        return is_string($token) && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function startSession(): void
    {
        // Local PHP needs a writable place to remember login and form tokens.
        // This stays outside public/ and is excluded from Git.
        if (in_array(Config::get('APP_ENV', 'local'), ['local', 'testing'], true)) {
            $sessionDirectory = dirname(__DIR__, 2) . '/storage/sessions';
            if (!is_dir($sessionDirectory) && !mkdir($sessionDirectory, 0700, true) && !is_dir($sessionDirectory)) {
                throw new \RuntimeException('Unable to create local session storage.');
            }
            session_save_path($sessionDirectory);
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('estelley_session');
        session_set_cookie_params([
            'httponly' => true,
            'secure' => Config::get('APP_ENV', 'local') === 'production',
            'samesite' => 'Lax',
            'path' => '/',
        ]);
        if (!session_start()) {
            throw new \RuntimeException('Unable to start the session.');
        }
    }
}
