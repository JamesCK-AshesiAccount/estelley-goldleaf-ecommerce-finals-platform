<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{SessionCart, ValidationException};
use App\Models\ProductRepository;

// I used AI explanations and suggestions to help with this part: prices and stock come from the database, not the posted form.
final class CartService
{
    public function __construct(private readonly ProductRepository $products) {}

    public static function productId(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,17}$/D', $value)) {
            throw new ValidationException(['cart' => 'Choose a valid product.']);
        }
        return (int)$value;
    }

    public static function quantity(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/^[1-9][0-9]?$/D', $value)) {
            throw new ValidationException(['cart' => 'Choose a whole quantity from 1 to 99.']);
        }
        return (int)$value;
    }

    public function add(int $id, int $quantity): void
    {
        if ($quantity < 1 || $quantity > SessionCart::MAX_QUANTITY) throw new ValidationException(['cart' => 'Choose a whole quantity from 1 to 99.']);
        $items = SessionCart::items();
        $newQuantity = ($items[$id] ?? 0) + $quantity;
        $this->checkStock($id, $newQuantity);
        SessionCart::set($id, $newQuantity);
    }

    public function update(int $id, int $quantity): void
    {
        if (!isset(SessionCart::items()[$id])) throw new ValidationException(['cart' => 'This item is not in your cart.']);
        $this->checkStock($id, $quantity);
        SessionCart::set($id, $quantity);
    }

    private function checkStock(int $id, int $quantity): void
    {
        if ($quantity < 1 || $quantity > SessionCart::MAX_QUANTITY) throw new ValidationException(['cart' => 'Choose a whole quantity from 1 to 99.']);
        $product = $this->products->byIds([$id])[$id] ?? null;
        if (!$product) throw new ValidationException(['cart' => 'This product is no longer available.']);
        if ($quantity > (int)$product['stock_quantity']) throw new ValidationException(['cart' => 'The requested quantity exceeds the available stock.']);
    }

    public function snapshot(): array
    {
        $items = SessionCart::items();
        $products = $this->products->byIds(array_keys($items));
        $lines = [];
        $subtotal = 0;
        $hasIssues = false;
        foreach ($items as $id => $quantity) {
            $product = $products[$id] ?? null;
            $issue = null;
            if (!$product) $issue = 'This item is no longer available. Please remove it.';
            elseif ((int)$product['stock_quantity'] < $quantity) $issue = 'Stock has changed. Reduce the quantity or remove this item.';
            $lineTotal = $product ? (int)$product['price_minor'] * $quantity : 0;
            if (!is_int($lineTotal) || $lineTotal < 0 || $subtotal > PHP_INT_MAX - $lineTotal) throw new \RuntimeException('Cart amount exceeds the supported range.');
            $subtotal += $lineTotal;
            $hasIssues = $hasIssues || $issue !== null;
            $lines[] = ['id' => $id, 'quantity' => $quantity, 'product' => $product, 'line_total_minor' => $lineTotal, 'issue' => $issue];
        }
        return ['lines' => $lines, 'subtotal_minor' => $subtotal, 'has_issues' => $hasIssues, 'count' => array_sum($items)];
    }
}
