<?php
declare(strict_types=1);
namespace App\Core;

// I used AI explanations and suggestions to help with this part: the session cart holds IDs and quantities, never trusted prices.
final class SessionCart
{
    public const MAX_QUANTITY = 99;
    public const MAX_LINES = 50;

    public static function items(): array
    {
        $clean = [];
        $stored = $_SESSION['cart'] ?? [];
        if (is_array($stored)) {
            foreach ($stored as $id => $quantity) {
                if (count($clean) >= self::MAX_LINES) break;
                if (is_int($id) && $id > 0 && is_int($quantity) && $quantity > 0 && $quantity <= self::MAX_QUANTITY) $clean[$id] = $quantity;
            }
        }
        $_SESSION['cart'] = $clean;
        return $clean;
    }

    public static function set(int $id, int $quantity): void
    {
        $items = self::items();
        if ($id < 1 || $quantity < 1 || $quantity > self::MAX_QUANTITY
            || (!isset($items[$id]) && count($items) >= self::MAX_LINES)) {
            throw new ValidationException(['cart' => 'This cart quantity cannot be saved.']);
        }
        $items[$id] = $quantity;
        $_SESSION['cart'] = $items;
    }

    public static function remove(int $id): void
    {
        $items = self::items();
        unset($items[$id]);
        $_SESSION['cart'] = $items;
    }

    public static function count(): int { return array_sum(self::items()); }
}
