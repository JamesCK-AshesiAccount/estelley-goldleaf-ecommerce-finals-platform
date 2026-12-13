<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{SessionCart, ValidationException};
use App\Models\{OrderRepository, ProductRepository};
use PDO;

// I used AI explanations and suggestions to help with this part: checkout rules. No gateway call belongs inside this transaction.
final class CheckoutService
{
    public const DEMO_DELIVERY_FEE = 3000;
    public const RESERVATION_SECONDS = 1200;
    private OrderRepository $orders;
    public function __construct(private readonly PDO $db) { $this->orders = new OrderRepository($db); }

    public function quote(): array
    {
        $cart = (new CartService(new ProductRepository($this->db)))->snapshot();
        if (!$cart['lines'] || $cart['has_issues']) throw new ValidationException(['form' => 'Review your cart and resolve unavailable items before checkout.']);
        $prices = [];
        foreach ($cart['lines'] as $line) $prices[$line['id']] = ['quantity' => $line['quantity'], 'price' => (int)$line['product']['price_minor']];
        $total = $cart['subtotal_minor'] + self::DEMO_DELIVERY_FEE;
        if (!is_int($total)) throw new \RuntimeException('Order total exceeds the supported range.');
        return ['cart' => $cart, 'total_minor' => $total, 'fingerprint' => self::fingerprint($prices)];
    }

    private static function fingerprint(array $prices): string
    {
        ksort($prices, SORT_NUMERIC);
        return hash('sha256', json_encode([$prices, self::DEMO_DELIVERY_FEE], JSON_THROW_ON_ERROR));
    }

    public function place(int $userId, array $input, array $items, string $key, string $fingerprint): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $key) || !preg_match('/^[a-f0-9]{64}$/D', $fingerprint)) throw new ValidationException(['form' => 'Please reopen checkout and try again.']);
        $this->db->beginTransaction();
        try {
            if (!$this->orders->customerActive($userId)) throw new ValidationException(['form' => 'Please sign in with an active account.']);
            $existing = $this->orders->byKey($userId, $key);
            if ($existing) { $this->db->commit(); return $existing['reference']; }
            $delivery = DeliveryDetails::validate($input);
            if (!$items || count($items) > SessionCart::MAX_LINES) throw new ValidationException(['form' => 'Your cart is empty or too large.']);
            foreach ($items as $id => $quantity) if (!is_int($id) || $id < 1 || !is_int($quantity) || $quantity < 1 || $quantity > SessionCart::MAX_QUANTITY) throw new ValidationException(['form' => 'Please review the cart quantities.']);
            // Insert the unique request key first. Concurrent repeats wait here and reuse the first order.
            $orderId = $this->orders->create($userId, $key, $delivery, self::DEMO_DELIVERY_FEE, time() + self::RESERVATION_SECONDS);
            if ($orderId === null) {
                $existing = $this->orders->byKey($userId, $key);
                if (!$existing) throw new \RuntimeException('Order lookup failed.');
                $this->db->commit(); return $existing['reference'];
            }
            $products = $this->orders->lockedProducts(array_keys($items));
            $prices = [];
            $subtotal = 0;
            foreach ($items as $id => $quantity) {
                $product = $products[$id] ?? null;
                if (!$product || !$product['active'] || !$product['category_active'] || (int)$product['stock_quantity'] < $quantity) throw new ValidationException(['form' => 'Availability has changed. Please review your cart.']);
                $lineTotal = (int)$product['price_minor'] * $quantity;
                if (!is_int($lineTotal) || $subtotal > PHP_INT_MAX - $lineTotal - self::DEMO_DELIVERY_FEE) throw new \RuntimeException('Order total exceeds the supported range.');
                $subtotal += $lineTotal;
                $prices[$id] = ['quantity' => $quantity, 'price' => (int)$product['price_minor']];
            }
            if (!hash_equals($fingerprint, self::fingerprint($prices))) throw new ValidationException(['form' => 'Prices or quantities changed. Reopen checkout to review the current total.']);
            foreach ($items as $id => $quantity) $this->orders->addItem($orderId, $products[$id], $quantity);
            $this->orders->finish($orderId, $subtotal, $subtotal + self::DEMO_DELIVERY_FEE);
            $reference = $this->orders->byKey($userId, $key)['reference'];
            $this->db->commit();
            return $reference;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
