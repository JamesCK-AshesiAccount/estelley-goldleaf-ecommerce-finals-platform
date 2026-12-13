<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\ValidationException;
use App\Models\PaymentRepository;
use PDO;

// I used AI explanations and suggestions to help with this part: payment flow: remote verification first, a short database transaction second.
final class PaymentService
{
    private PaymentRepository $payments;
    public function __construct(private readonly PDO $db, private readonly PaymentGateway $gateway) { $this->payments = new PaymentRepository($db); }

    public function start(string $orderReference, int $userId): string
    {
        $callback = PaystackClient::callbackUrl();
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT * FROM estelley.orders WHERE reference = :reference AND user_id = :user' . $this->payments->lock());
            $query->execute(['reference' => $orderReference, 'user' => $userId]); $order = $query->fetch();
            if (!$order || $order['status'] !== 'awaiting_payment' || (int)$order['expires_at'] <= time()) throw new ValidationException(['payment' => 'This order is not available for payment.']);
            $existing = $this->payments->forOrder((int)$order['id']);
            if ($existing) {
                if ($existing['state'] === 'pending' && PaystackClient::checkoutUrl($existing['authorization_url'])) { $this->db->commit(); return $existing['authorization_url']; }
                throw new ValidationException(['payment' => 'A payment attempt already exists. Verify its status before attempting another payment.']);
            }
            $query = $this->db->prepare('SELECT email FROM estelley.users WHERE id = :id'); $query->execute(['id' => $userId]); $email = $query->fetchColumn();
            $reference = 'egpay-' . bin2hex(random_bytes(16));
            $query = $this->db->prepare("INSERT INTO estelley.payments (order_id, reference, amount_minor, currency, email) VALUES (:order, :reference, :amount, 'GHS', :email)");
            $query->execute(['order' => $order['id'], 'reference' => $reference, 'amount' => $order['total_minor'], 'email' => $email]);
            $this->db->commit();
        } catch (\Throwable $error) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $error; }
        $response = $this->gateway->initialize(['email' => $email, 'amount' => (int)$order['total_minor'], 'currency' => 'GHS', 'reference' => $reference,
            'callback_url' => $callback, 'channels' => ['card', 'mobile_money']]);
        if (($response['reference'] ?? '') !== $reference || !PaystackClient::checkoutUrl($response['authorization_url'] ?? null)) throw new \RuntimeException('Gateway checkout response did not match.');
        $query = $this->db->prepare("UPDATE estelley.payments SET authorization_url = :url, state = 'pending' WHERE reference = :reference AND state = 'initializing'");
        $query->execute(['url' => $response['authorization_url'], 'reference' => $reference]);
        return $response['authorization_url'];
    }

    public function verify(string $reference, ?int $userId = null): array
    {
        $payment = $this->payments->byReference($reference);
        if (!$payment || ($userId !== null && (int)$payment['user_id'] !== $userId)) throw new ValidationException(['payment' => 'Payment not found.']);
        if (in_array($payment['state'], ['success', 'review'], true)) { $this->payments->acknowledge($reference); return $payment; }
        $data = $this->gateway->verify($reference);
        if (($data['reference'] ?? '') !== $reference || ($data['domain'] ?? '') !== 'test' || ($data['currency'] ?? '') !== 'GHS'
            || !is_int($data['amount'] ?? null) || $data['amount'] !== (int)$payment['amount_minor']
            || strtolower($data['customer']['email'] ?? '') !== strtolower($payment['email'])) {
            throw new ValidationException(['payment' => 'Verified payment details do not match this order. Contact the administrator with your reference.']);
        }
        if (($data['status'] ?? '') !== 'success') {
            $query = $this->db->prepare('UPDATE estelley.payments SET gateway_status = :status WHERE reference = :reference');
            $query->execute(['status' => substr((string)($data['status'] ?? 'unknown'), 0, 40), 'reference' => $reference]);
            return $this->payments->byReference($reference);
        }
        $gatewayId = (string)($data['id'] ?? '');
        if (!preg_match('/^[0-9]{1,64}$/D', $gatewayId)) throw new ValidationException(['payment' => 'The payment receipt is invalid.']);
        $this->db->beginTransaction();
        try {
            // Lock order before payment, matching cancellation/expiry's order lock.
            $query = $this->db->prepare('SELECT status, expires_at FROM estelley.orders WHERE id = :id' . $this->payments->lock());
            $query->execute(['id' => $payment['order_id']]); $order = $query->fetch();
            $query = $this->db->prepare('SELECT state FROM estelley.payments WHERE reference = :reference' . $this->payments->lock());
            $query->execute(['reference' => $reference]); $state = $query->fetchColumn();
            if (in_array($state, ['success', 'review'], true)) { $this->db->commit(); return $this->payments->byReference($reference); }
            $state = $order['status'] === 'awaiting_payment' && (int)$order['expires_at'] > time() ? 'success' : 'review';
            $query = $this->db->prepare("UPDATE estelley.payments SET state = :state, gateway_id = :gateway, gateway_status = 'success', verified_at = :time WHERE reference = :reference");
            $query->execute(['state' => $state, 'gateway' => $gatewayId, 'time' => time(), 'reference' => $reference]);
            if ($state === 'success') { $query = $this->db->prepare("UPDATE estelley.orders SET status = 'paid' WHERE id = :id"); $query->execute(['id' => $payment['order_id']]); }
            $this->payments->acknowledge($reference);
            $this->db->commit();
            return $this->payments->byReference($reference);
        } catch (\Throwable $error) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $error; }
    }
}
