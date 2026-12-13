<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\ValidationException;
use App\Models\UserRepository;
use App\Models\RateLimiter;

/** I used AI explanations and suggestions to help with this part: account rules; independent of HTML and HTTP redirects. */
final class AuthService
{
    private const PASSWORD_OPTIONS = ['cost' => 12];
    // Public dummy hash: used only to perform bcrypt work for nonexistent accounts.
    private const DUMMY_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    public function __construct(private readonly UserRepository $users, private readonly RateLimiter $limiter) {}

    public static function text(array $input, string $key): string
    {
        return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    }

    public static function registrationErrors(array $input): array
    {
        $errors = [];
        $name = self::text($input, 'name');
        $email = strtolower(self::text($input, 'email'));
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
            $errors['name'] = 'Enter your name using 2–100 characters.';
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        // bcrypt has a 72-byte input limit. Never silently truncate a password.
        if (strlen($password) > 72) {
            $errors['password'] = 'This password is too long. Please use a shorter password.';
        } elseif (mb_strlen($password) < 12 || str_contains($password, "\0")
            || !preg_match('/[A-Z]/', $password) || !preg_match('/[\p{P}\p{S}]/u', $password)) {
            $errors['password'] = 'Use a password of at least 12 characters containing a capital letter and a special character, such as %, ^, & or *.';
        }
        if (!is_string($input['password_confirmation'] ?? null) || $password !== $input['password_confirmation']) {
            $errors['password_confirmation'] = 'The passwords must match.';
        }
        return $errors;
    }

    public function register(array $input, string $ip): array
    {
        $this->throttle('register:ip:' . $ip, 10);
        $errors = self::registrationErrors($input);
        if ($errors) throw new ValidationException($errors);
        $user = $this->users->createCustomer(self::text($input, 'name'), strtolower(self::text($input, 'email')),
            password_hash($input['password'], PASSWORD_BCRYPT, self::PASSWORD_OPTIONS));
        if (!$user) {
            throw new ValidationException(['form' => 'An account could not be created with these details. Try signing in if you already have an account.']);
        }
        return $user;
    }

    public function authenticate(array $input, string $ip): array
    {
        $email = strtolower(self::text($input, 'email'));
        $this->throttle('login:ip:' . $ip, 60);
        $this->throttle('login:email:' . $email, 10);
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        $valid = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL)
            && $password !== '' && strlen($password) <= 72 && !str_contains($password, "\0");
        $user = $valid ? $this->users->byEmail($email) : null;
        $matches = password_verify($valid ? $password : '', $user['password_hash'] ?? self::DUMMY_HASH);
        if (!$matches || !$user || $user['status'] !== 'active') {
            throw new ValidationException(['form' => 'Email or password is incorrect.']);
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, self::PASSWORD_OPTIONS)) {
            $this->users->updateHash((int)$user['id'], password_hash($password, PASSWORD_BCRYPT, self::PASSWORD_OPTIONS));
        }
        unset($user['password_hash']);
        return $user;
    }

    private function throttle(string $identity, int $limit): void
    {
        if (!$this->limiter->allow($identity, $limit)) {
            throw new ValidationException(['rate_limit' => 'Too many attempts. Please wait 15 minutes before trying again.']);
        }
    }
}
