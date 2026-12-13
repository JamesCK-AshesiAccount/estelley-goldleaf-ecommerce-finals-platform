<?php
declare(strict_types=1);
namespace App\Controllers;

/** I used AI explanations and suggestions to help with this part: homepage implementation based on the approved design reference. */
final class FoundationController
{
    public function index(): void
    {
        $title = 'Estelley Goldleaf — The art of caring.';
        $featuredProducts=[];
        try { $featuredProducts=array_slice((new \App\Models\ProductRepository(\App\Core\Database::connect()))->search(\App\Services\CatalogueFilters::from(['in_stock'=>'1']))['products'],0,3); }
        catch (\Throwable $error) { error_log('[Estelley] Shop preview unavailable.'); }
        require dirname(__DIR__) . '/Views/foundation.php';
    }
}
