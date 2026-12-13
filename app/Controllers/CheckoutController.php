<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Database, SessionCart, ValidationException};
use App\Models\OrderRepository;
use App\Services\{AccountAccess, CheckoutService, ReservationService};

// I used AI explanations and suggestions to help with this part: checkout HTTP flow. Customers can only read or cancel their own orders.
final class CheckoutController
{
    public function __construct(private ?\PDO $db = null) {}
    private function database(): \PDO { return $this->db ??= Database::connect(); }

    private function customer(): ?array
    {
        header('Cache-Control: no-store');
        $user = isset($_SESSION['user_id']) ? AccountAccess::current($this->database()) : null;
        if (!$user) { header('Location: /login', true, 303); return null; }
        return $user;
    }

    public function form(): void
    {
        if (!isset($_SESSION['user_id'])) $_SESSION['after_login'] = '/checkout';
        $user = $this->customer();
        if (!$user) return;
        (new ReservationService($this->database()))->expire(null, (int)$user['id']);
        $this->renderForm($user);
    }

    private function renderForm(array $user, array $errors = [], array $old = []): void
    {
        try { $quote = (new CheckoutService($this->database()))->quote(); }
        catch (ValidationException $error) {
            $_SESSION['cart_message'] = ['text' => $error->errors['form'], 'error' => true];
            header('Location: /cart', true, 303); return;
        }
        $current = $_SESSION['checkout_form'] ?? [];
        if (($current['fingerprint'] ?? '') !== $quote['fingerprint'] || ($current['issued'] ?? 0) < time() - 1200) {
            $current = ['key' => bin2hex(random_bytes(32)), 'fingerprint' => $quote['fingerprint'], 'issued' => time()];
            $_SESSION['checkout_form'] = $current;
        }
        $requestKey = $current['key'];
        $_SESSION['checkout_requests'][$requestKey] = $current;
        while (count($_SESSION['checkout_requests']) > 5) array_shift($_SESSION['checkout_requests']);
        $title = 'Checkout — Estelley Goldleaf';
        require dirname(__DIR__) . '/Views/checkout/form.php';
    }

    public function place(): void
    {
        $user = $this->customer();
        if (!$user) return;
        $old = [];
        foreach (['recipient_name', 'phone', 'address', 'city', 'delivery_notes'] as $key) $old[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        try {
            $key = $_POST['checkout_key'] ?? null;
            $request = is_string($key) ? ($_SESSION['checkout_requests'][$key] ?? null) : null;
            if (!$request) throw new ValidationException(['form' => 'Please reopen checkout before placing an order.']);
            (new ReservationService($this->database()))->expire(null, (int)$user['id']);
            $reference = (new CheckoutService($this->database()))->place((int)$user['id'], $_POST, SessionCart::items(), $key, $request['fingerprint']);
            if (empty($request['placed'])) {
                $_SESSION['cart'] = [];
                unset($_SESSION['checkout_form']);
                $_SESSION['checkout_requests'][$key]['placed'] = true;
            }
            header('Location: /order?' . http_build_query(['reference' => $reference]), true, 303);
        } catch (ValidationException $error) {
            http_response_code(422);
            $this->renderForm($user, $error->errors, $old);
        } catch (\Throwable $error) {
            error_log('[Estelley] Checkout failed: ' . get_class($error));
            http_response_code(503);
            echo 'Checkout could not be completed. Your cart is retained. Check your orders before retrying.';
        }
    }

    public function orders(): void
    {
        $user = $this->customer();
        if (!$user) return;
        (new ReservationService($this->database()))->expire(null, (int)$user['id']);
        $orders = (new OrderRepository($this->database()))->recent((int)$user['id']);
        $title = 'Your orders — Estelley Goldleaf';
        require dirname(__DIR__) . '/Views/checkout/orders.php';
    }

    public function show(): void
    {
        $user = $this->customer();
        if (!$user) return;
        $reference = $_GET['reference'] ?? null;
        if (!is_string($reference) || !preg_match('/^eg-[a-f0-9]{32}$/D', $reference)) { http_response_code(404); echo 'Order not found.'; return; }
        (new ReservationService($this->database()))->expire(null, (int)$user['id']);
        $model = new OrderRepository($this->database());
        $order = $model->forCustomer($reference, (int)$user['id']);
        if (!$order) { http_response_code(404); echo 'Order not found.'; return; }
        $items = $model->items((int)$order['id']);
        $payment = (new \App\Models\PaymentRepository($this->database()))->forOrder((int)$order['id']);
        $paymentMessage = $_SESSION['payment_message'] ?? null;
        unset($_SESSION['payment_message']);
        $title = 'Your order — Estelley Goldleaf';
        require dirname(__DIR__) . '/Views/checkout/order.php';
    }

    public function cancel(): void
    {
        $user = $this->customer();
        if (!$user) return;
        $reference = $_POST['reference'] ?? null;
        if (!is_string($reference) || !preg_match('/^eg-[a-f0-9]{32}$/D', $reference)) { http_response_code(404); echo 'Order not found.'; return; }
        try { (new ReservationService($this->database()))->cancel($reference, (int)$user['id']); }
        catch (ValidationException $error) { http_response_code(404); echo 'Order not found.'; return; }
        header('Location: /order?' . http_build_query(['reference' => $reference]), true, 303);
    }
}
