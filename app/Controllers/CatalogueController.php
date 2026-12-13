<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Database, ValidationException};
use App\Models\ProductRepository;
use App\Services\CatalogueFilters;

// I used AI explanations and suggestions to help with this part: receive filters, ask the model for products and render the page.
final class CatalogueController
{
    public function __construct(private ?\PDO $db = null) {}

    public function index(): void
    {
        $errors = [];
        try { $filters = CatalogueFilters::from($_GET); }
        catch (ValidationException $error) {
            http_response_code(422);
            $errors = $error->errors;
            $filters = new CatalogueFilters();
        }
        try {
            $model = new ProductRepository($this->db ??= Database::connect());
            $categories = $model->categories();
            // Invalid filters should not silently return unfiltered products.
            $result = $errors ? ['products' => [], 'total' => 0, 'page' => 1, 'pages' => 1] : $model->search($filters);
        } catch (\Throwable $error) { $this->unavailable($error); return; }
        $title = 'Shop — Estelley Goldleaf';
        require dirname(__DIR__) . '/Views/catalogue/index.php';
    }

    public function show(): void
    {
        $slug = $_GET['slug'] ?? null;
        if (!is_string($slug) || strlen($slug) > 100 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
            $this->notFound(); return;
        }
        try { $product = (new ProductRepository($this->db ??= Database::connect()))->bySlug($slug); }
        catch (\Throwable $error) { $this->unavailable($error); return; }
        if (!$product) { $this->notFound(); return; }
        $title = $product['name'] . ' — Estelley Goldleaf';
        require dirname(__DIR__) . '/Views/catalogue/show.php';
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo 'This product is not available. Please return to the shop.';
    }

    private function unavailable(\Throwable $error): void
    {
        error_log('[Estelley] Catalogue request failed: ' . get_class($error));
        http_response_code(503);
        echo 'The shop is temporarily unavailable. Please try again shortly.';
    }
}
