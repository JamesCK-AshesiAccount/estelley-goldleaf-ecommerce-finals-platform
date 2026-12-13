<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Config, Database, ValidationException};
use App\Models\PaymentRepository;
use App\Services\{AccountAccess, PaymentGateway, PaystackClient, PaymentService, PaystackWebhook};

// I used AI explanations and suggestions to help with this part: test payment endpoints. Browser forms use CSRF; the webhook uses signatures.
final class PaymentController
{
    public function __construct(private ?\PDO $db = null, private ?PaymentGateway $gateway = null) {}
    private function database(): \PDO { return $this->db ??= Database::connect(); }
    private function service(): PaymentService { return new PaymentService($this->database(), $this->gateway ??= new PaystackClient()); }
    private function customer(): ?array
    {
        header('Cache-Control: no-store');
        $user = isset($_SESSION['user_id']) ? AccountAccess::current($this->database()) : null;
        if (!$user) header('Location: /login', true, 303);
        return $user;
    }

    public function start(): void
    {
        $user = $this->customer(); if (!$user) return;
        $reference = $_POST['order_reference'] ?? null;
        if (!is_string($reference) || !preg_match('/^eg-[a-f0-9]{32}$/D', $reference)) { http_response_code(404); echo 'Order not found.'; return; }
        try { $url = $this->service()->start($reference, (int)$user['id']); header('Location: ' . $url, true, 303); }
        catch (\Throwable $error) {
            error_log('[Estelley] Payment initialization failed: ' . get_class($error));
            $_SESSION['payment_message'] = $error instanceof ValidationException ? $error->errors['payment'] : 'Test payment could not be started. Check the test key and verify any existing attempt before paying again.';
            $this->orderRedirect($reference);
        }
    }

    public function callback(): void { $this->check($_GET['reference'] ?? null); }
    public function verify(): void { $this->check($_POST['payment_reference'] ?? null); }

    private function check(mixed $reference): void
    {
        $user = $this->customer(); if (!$user) return;
        if (!is_string($reference) || !preg_match('/^egpay-[a-f0-9]{32}$/D', $reference)) { http_response_code(404); echo 'Payment not found.'; return; }
        $payment = (new PaymentRepository($this->database()))->byReference($reference);
        if (!$payment || (int)$payment['user_id'] !== (int)$user['id']) { http_response_code(404); echo 'Payment not found.'; return; }
        try {
            $result = $this->service()->verify($reference, (int)$user['id']);
            $_SESSION['payment_message'] = match ($result['state']) {
                'success' => 'Test payment verified successfully.',
                'review' => 'Payment received, but the reservation is no longer active. Administrator review is required. Do not pay again.',
                default => 'Payment has not been confirmed as successful. You can check again; do not start another payment if unsure.'
            };
        } catch (\Throwable $error) {
            error_log('[Estelley] Payment verification failed: ' . get_class($error));
            $_SESSION['payment_message'] = $error instanceof ValidationException ? $error->errors['payment'] : 'Payment could not be verified. Keep your reference and check again before making another payment.';
        }
        $this->orderRedirect($payment['order_reference']);
    }

    private function orderRedirect(string $reference): void { header('Location: /order?' . http_build_query(['reference' => $reference]), true, 303); }

    public function webhook(): void
    {
        $body = file_get_contents('php://input', false, null, 0, 1048577);
        if (!is_string($body) || strlen($body) > 1048576) { http_response_code(413); return; }
        $key = Config::get('PAYSTACK_SECRET_KEY');
        if (!str_starts_with($key, 'sk_test_')) { http_response_code(503); return; }
        if (!PaystackWebhook::valid($body, $_SERVER['HTTP_PAYSTACK_SIGNATURE'] ?? null, $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? null, $key, Config::get('PAYSTACK_WEBHOOK_SECRET'))) { http_response_code(401); return; }
        try { PaystackWebhook::queue($body, new PaymentRepository($this->database())); http_response_code(200); }
        catch (\JsonException $error) { http_response_code(400); }
        catch (\Throwable $error) { error_log('[Estelley] Webhook queue failed: ' . get_class($error)); http_response_code(503); }
    }
}
