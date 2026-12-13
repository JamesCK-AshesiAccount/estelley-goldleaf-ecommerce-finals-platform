<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Database, SessionCart, ValidationException};
use App\Models\ProductRepository;
use App\Services\CartService;

// I used AI explanations and suggestions to help with this part: cart actions. The router checks CSRF before calling write actions.
final class CartController
{
    public function __construct(private ?\PDO $db = null) {}

    private function service(): CartService
    {
        return new CartService(new ProductRepository($this->db ??= Database::connect()));
    }

    public function index(): void
    {
        header('Cache-Control: no-store');
        try {
            $cart = SessionCart::items() ? $this->service()->snapshot()
                : ['lines' => [], 'subtotal_minor' => 0, 'has_issues' => false, 'count' => 0];
        } catch (\Throwable $error) {
            error_log('[Estelley] Cart lookup failed: ' . get_class($error));
            http_response_code(503);
            echo 'Your cart is temporarily unavailable. Please try again soon.';
            return;
        }
        $message = $_SESSION['cart_message'] ?? null;
        unset($_SESSION['cart_message']);
        $title = 'Your cart — Estelley Goldleaf';
        require dirname(__DIR__) . '/Views/cart/index.php';
    }

    public function add(): void { $this->change('add'); }
    public function update(): void { $this->change('update'); }
    public function remove(): void { $this->change('remove'); }

    private function change(string $action): void
    {
        header('Cache-Control: no-store');
        try {
            $id = CartService::productId($_POST['product_id'] ?? null);
            if ($action === 'remove') SessionCart::remove($id);
            else {
                $quantity = CartService::quantity($_POST['quantity'] ?? null);
                if ($action === 'add') $this->service()->add($id, $quantity);
                else $this->service()->update($id, $quantity);
            }
            $_SESSION['cart_message'] = ['text' => $action === 'remove' ? 'The item was removed.' : 'The item is now in your cart.', 'error' => false];
        } catch (ValidationException $error) {
            $_SESSION['cart_message'] = ['text' => $error->errors['cart'] ?? 'Please check the cart details.', 'error' => true];
        } catch (\Throwable $error) {
            error_log('[Estelley] Cart change failed: ' . get_class($error));
            $_SESSION['cart_message'] = ['text' => 'Your cart was not updated. Please try again.', 'error' => true];
        }
        header('Location: /cart', true, 303);
    }
}
