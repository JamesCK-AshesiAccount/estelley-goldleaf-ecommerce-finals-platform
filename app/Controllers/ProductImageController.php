<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Database,ValidationException};
use App\Services\{AccountAccess,CartService,ProductImage};

// I used AI explanations and suggestions to help with this part: image response. Hidden products require an active administrator.
final class ProductImageController
{
    public function __construct(private ?\PDO $db=null) {}
    public function show(): void
    {
        header('Cache-Control: no-store');
        try { $id=CartService::productId($_GET['id']??null); }
        catch (ValidationException $error) { http_response_code(404); return; }
        $db=$this->db??=Database::connect();
        $query=$db->prepare('SELECT p.image_filename,p.active,c.active AS category_active FROM estelley.products p JOIN estelley.categories c ON c.id=p.category_id WHERE p.id=?'); $query->execute([$id]); $product=$query->fetch();
        if (!$product) { http_response_code(404); return; }
        if (!$product['active'] || !$product['category_active']) {
            $user=isset($_SESSION['user_id'])?AccountAccess::current($db):null;
            if (!$user || $user['role']!=='admin') { http_response_code(404); return; }
        }
        $path=ProductImage::path($product['image_filename']??'',$db);
        if (!$path) { http_response_code(404); return; }
        header('Content-Type: image/jpeg'); header('X-Content-Type-Options: nosniff');
        header('Content-Length: '.filesize($path)); readfile($path);
    }
}
