<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Money, ValidationException};
use PDO;

// I used AI explanations and suggestions to help with this part: management rules. Regular product edits never replace available stock.
final class AdminService
{
    public function __construct(private readonly PDO $db) {}
    private function requireAdmin(int $id): void
    {
        $query = $this->db->prepare("SELECT id FROM estelley.users WHERE id = :id AND role = 'admin' AND status = 'active'");
        $query->execute(['id' => $id]);
        if ($query->fetchColumn() === false) throw new ValidationException(['form' => 'Active administrator access is required.']);
    }
    private static function text(array $input, string $key): string { return is_string($input[$key] ?? null) ? trim($input[$key]) : ''; }
    private static function flag(array $input, string $key): bool
    {
        if (isset($input[$key]) && $input[$key] !== '1') throw new ValidationException([$key => 'Use the checkbox for this setting.']);
        return isset($input[$key]);
    }
    private static function whole(mixed $value, int $minimum, int $maximum): ?int
    {
        if (!is_string($value) || !preg_match('/^-?[0-9]{1,9}$/D', $value)) return null;
        $number = (int)$value; return $number >= $minimum && $number <= $maximum ? $number : null;
    }
    public function productImage(int $actor,int $id,int $version,array $file,bool $remove=false): void
    {
        $this->requireAdmin($actor);
        $query=$this->db->prepare('SELECT image_filename,version FROM estelley.products WHERE id=?'); $query->execute([$id]); $product=$query->fetch();
        if (!$product || (int)$product['version']!==$version) throw new ValidationException(['image'=>'Product changed. Refresh before updating its photo.']);
        $filename=null;
        if (!$remove) {
            if (($file['error']??null)!==UPLOAD_ERR_OK || !is_string($file['tmp_name']??null) || !is_uploaded_file($file['tmp_name'])) throw new ValidationException(['image'=>'Choose a photo up to 4 MB and try again.']);
            $filename=ProductImage::store($file['tmp_name'],$this->db);
        }
        try {
            $query=$this->db->prepare('UPDATE estelley.products SET image_filename=:image,version=version+1 WHERE id=:id AND version=:version');
            $query->execute(['image'=>$filename,'id'=>$id,'version'=>$version]);
            if ($query->rowCount()!==1) throw new ValidationException(['image'=>'Product changed. Refresh before updating its photo.']);
        } catch (\Throwable $error) { if ($filename && ($path=ProductImage::path($filename))) unlink($path); throw $error; }
        if (($old=ProductImage::path($product['image_filename']??''))) unlink($old);
    }
    public function saveProduct(int $actor, array $input, ?int $id = null): int
    {
        $this->requireAdmin($actor);
        $errors = []; $data = [];
        foreach (['name' => [2,150], 'description' => [10,5000], 'sku' => [1,60], 'slug' => [1,100]] as $key => [$min,$max]) {
            $data[$key] = self::text($input, $key);
            $controlPattern = $key === 'description' ? '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/' : '/[\x00-\x1f\x7f]/';
            if (mb_strlen($data[$key]) < $min || mb_strlen($data[$key]) > $max || preg_match($controlPattern, $data[$key])) $errors[$key] = 'Please check the product ' . $key . '.';
        }
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $data['slug'])) $errors['slug'] = 'Use lowercase words separated by hyphens for the URL name.';
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/D', $data['sku'])) $errors['sku'] = 'Use letters, numbers, dots, underscores or hyphens for the SKU.';
        $category = self::whole($input['category_id'] ?? null, 1, 999999999);
        $price = Money::parse(self::text($input, 'price'));
        if ($category === null) $errors['category'] = 'Choose a category.';
        if ($price === null) $errors['price'] = 'Enter a non-negative price with up to two decimal places.';
        $version = self::whole($input['version'] ?? null, 1, 999999999);
        if ($id !== null && $version === null) $errors['version'] = 'Reopen the product before editing.';
        $initial = self::whole($input['initial_stock'] ?? '0', 0, 1000000);
        if ($id === null && $initial === null) $errors['stock'] = 'Enter a whole initial stock quantity from 0 to 1,000,000.';
        $data['active'] = self::flag($input, 'active'); $data['is_demo'] = self::flag($input, 'is_demo');
        if ($errors) throw new ValidationException($errors);
        $query = $this->db->prepare('SELECT id FROM estelley.categories WHERE id = ?'); $query->execute([$category]);
        if ($query->fetchColumn() === false) throw new ValidationException(['category' => 'This category does not exist.']);
        $this->db->beginTransaction();
        try {
            $sql = $id === null
                ? 'INSERT INTO estelley.products (name, description, sku, slug, category_id, price_minor, active, is_demo, stock_quantity) VALUES (:name,:description,:sku,:slug,:category,:price,:active,:demo,:stock) RETURNING id'
                : 'UPDATE estelley.products SET name=:name, description=:description, sku=:sku, slug=:slug, category_id=:category, price_minor=:price, active=:active, is_demo=:demo, version=version+1 WHERE id=:id AND version=:version RETURNING id';
            $query = $this->db->prepare($sql);
            foreach (['name','description','sku','slug'] as $key) $query->bindValue(':' . $key, $data[$key]);
            $query->bindValue(':category', $category, PDO::PARAM_INT); $query->bindValue(':price', $price, PDO::PARAM_INT);
            $query->bindValue(':active', $data['active'], PDO::PARAM_BOOL); $query->bindValue(':demo', $data['is_demo'], PDO::PARAM_BOOL);
            if ($id === null) $query->bindValue(':stock', $initial, PDO::PARAM_INT);
            else { $query->bindValue(':id', $id, PDO::PARAM_INT); $query->bindValue(':version', $version, PDO::PARAM_INT); }
            $query->execute(); $saved = $query->fetchColumn(); $query->closeCursor();
            if ($saved === false) throw new ValidationException(['form' => 'This product changed or no longer exists. Reopen it before saving.']);
            if ($id === null && $initial > 0) $this->movement((int)$saved, $actor, $initial, $initial, 'Initial administrator stock entry');
            $this->db->commit(); return (int)$saved;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($error instanceof \PDOException && (($error->errorInfo[0] ?? '') === '23505'
                || ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' && str_contains($error->getMessage(), 'UNIQUE constraint failed')))) {
                throw new ValidationException(['form' => 'That SKU or URL name is already used by another product.']);
            }
            throw $error;
        }
    }
    public function adjustStock(int $actor, int $id, array $input): void
    {
        $this->requireAdmin($actor);
        $delta = self::whole($input['quantity_change'] ?? null, -1000000, 1000000); $reason = self::text($input, 'reason');
        if ($delta === null || $delta === 0 || mb_strlen($reason) < 5 || mb_strlen($reason) > 250 || preg_match('/[\x00-\x1f\x7f]/', $reason)) throw new ValidationException(['stock' => 'Enter a non-zero whole stock change and a reason of 5–250 characters.']);
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('UPDATE estelley.products SET stock_quantity=stock_quantity+:delta, version=version+1 WHERE id=:id AND stock_quantity+:check >= 0 RETURNING stock_quantity');
            $query->execute(['delta'=>$delta,'id'=>$id,'check'=>$delta]); $quantity = $query->fetchColumn(); $query->closeCursor();
            if ($quantity === false) throw new ValidationException(['stock' => 'The product is missing or this change would make available stock negative.']);
            $this->movement($id,$actor,$delta,(int)$quantity,$reason); $this->db->commit();
        } catch (\Throwable $error) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $error; }
    }
    private function movement(int $id,int $actor,int $change,int $quantity,string $reason): void
    {
        $query=$this->db->prepare('INSERT INTO estelley.inventory_movements (product_id,actor_id,quantity_change,resulting_quantity,reason) VALUES (:product,:actor,:change,:quantity,:reason)');
        $query->execute(['product'=>$id,'actor'=>$actor,'change'=>$change,'quantity'=>$quantity,'reason'=>$reason]);
    }
    public function saveCategory(int $actor,array $input): void
    {
        $this->requireAdmin($actor); $name=self::text($input,'name'); $slug=self::text($input,'slug');
        if (mb_strlen($name)<2 || mb_strlen($name)>100 || strlen($slug)>80 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug) || preg_match('/[\x00-\x1f\x7f]/',$name)) throw new ValidationException(['category'=>'Enter a category name and a lowercase hyphenated URL name.']);
        $query=$this->db->prepare('INSERT INTO estelley.categories (name,slug) VALUES (:name,:slug) ON CONFLICT (slug) DO NOTHING'); $query->execute(['name'=>$name,'slug'=>$slug]);
        if ($query->rowCount()===0) throw new ValidationException(['category'=>'That category URL name is already in use.']);
    }
    public function categoryVisibility(int $actor,int $id,bool $active): void
    {
        $this->requireAdmin($actor); $query=$this->db->prepare('UPDATE estelley.categories SET active=:active WHERE id=:id');
        $query->bindValue(':active',$active,PDO::PARAM_BOOL); $query->bindValue(':id',$id,PDO::PARAM_INT); $query->execute();
    }
    public function fulfill(int $actor,string $reference,string $expected,string $next): void
    {
        $this->requireAdmin($actor);
        if ((['unfulfilled'=>'processing','processing'=>'dispatched','dispatched'=>'delivered'][$expected]??null)!==$next) throw new ValidationException(['fulfillment'=>'Choose the next valid fulfilment stage.']);
        $query=$this->db->prepare("UPDATE estelley.orders SET fulfillment_status=:next WHERE reference=:reference AND fulfillment_status=:expected AND status='paid' AND kind='product'
            AND id IN (SELECT order_id FROM estelley.payments WHERE state='success')");
        $query->execute(['next'=>$next,'reference'=>$reference,'expected'=>$expected]);
        if ($query->rowCount()!==1) throw new ValidationException(['fulfillment'=>'The order must have a verified payment and the expected current stage. Refresh the order.']);
    }
}
