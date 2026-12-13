<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AuthSession, Config, Database, ValidationException};
use App\Models\{UserRepository, RateLimiter};
use App\Services\AuthService;
use App\Services\AccountAccess;

/** I used AI explanations and suggestions to help with this part: HTTP layer: render forms, call account rules and redirect safely. */
final class AuthController
{
    public function __construct(private ?\PDO $db = null) {}

    private function database(): \PDO
    {
        return $this->db ??= Database::connect();
    }

    public function registerForm(): void { $this->form('register'); }
    public function loginForm(): void { $this->form('login'); }

    public function register(): void { $this->submit('register'); }
    public function login(): void { $this->submit('login'); }

    public function logout(): void
    {
        AuthSession::forget();
        $_SESSION['notice'] = 'You have signed out.';
        $this->redirect('/login');
    }

    public function dashboard(): void
    {
        $user = $this->currentUser();
        if (!$user) { $this->redirect('/login'); return; }
        header('Cache-Control: no-store');
        $title = 'My Care — Estelley Goldleaf';
        $careRequests=[]; $recentOrders=[]; $accountDataAvailable=true;
        try {
            $careRequests=array_slice((new \App\Models\CareRepository($this->database()))->forCustomer((int)$user['id']),0,5);
            $recentOrders=array_slice((new \App\Models\OrderRepository($this->database()))->recent((int)$user['id']),0,5);
        } catch (\PDOException $error) { $accountDataAvailable=false; error_log('[Estelley] Account summary unavailable.'); }

        require dirname(__DIR__) . '/Views/auth/dashboard.php';
    }

    private function currentUser(): ?array
    {
        return AccountAccess::current($this->database());
    }

    private function submit(string $mode): void
    {
        header('Cache-Control: no-store');
        $old = ['name' => AuthService::text($_POST, 'name'), 'email' => AuthService::text($_POST, 'email')];
        try {
            $db = $this->database();
            $service = new AuthService(new UserRepository($db), new RateLimiter($db, Config::get('APP_KEY')));
            // Use the direct peer address. Do not trust client-supplied forwarding headers.
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user = $mode === 'register' ? $service->register($_POST, $ip) : $service->authenticate($_POST, $ip);
            if ($mode === 'register') {
                // Registration creates an account; signing in is a separate step.
                unset($_SESSION['user_id'], $_SESSION['authenticated_at'], $_SESSION['last_activity']);
                if (!session_regenerate_id(true)) throw new \RuntimeException('Session renewal failed.');
                $_SESSION['notice'] = 'Your account has been created. Please sign in to continue.';
                $this->redirect('/login');
                return;
            }
            $requestedDestination = $_SESSION['after_login'] ?? '';
            $destination = in_array($requestedDestination, ['/checkout','/care/request','/care/bookings'], true) ? $requestedDestination : ($user['role'] === 'admin' ? '/admin' : '/account');
            $careSelection = $_SESSION['care_selection'] ?? null;
            AuthSession::login((int)$user['id']);
            if ($destination === '/care/request' && is_array($careSelection)) $_SESSION['care_selection'] = $careSelection;
            $this->redirect($destination);
        } catch (ValidationException $error) {
            http_response_code(isset($error->errors['rate_limit']) ? 429 : 422);
            if (isset($error->errors['rate_limit'])) header('Retry-After: 900');
            $this->form($mode, $error->errors, $old);
        } catch (\Throwable $error) {
            error_log('[Estelley] Account request failed: ' . get_class($error));
            http_response_code(503);
            $this->form($mode, ['form' => 'Account access is temporarily unavailable. Please try again later.'], $old);
        }
    }

    private function form(string $mode, array $errors = [], array $old = []): void
    {
        header('Cache-Control: no-store');
        $title = ($mode === 'register' ? 'Create your account' : 'Sign in') . ' — Estelley Goldleaf';
        $notice = $_SESSION['notice'] ?? null;
        unset($_SESSION['notice']);
        require dirname(__DIR__) . '/Views/auth/form.php';
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
    }
}
