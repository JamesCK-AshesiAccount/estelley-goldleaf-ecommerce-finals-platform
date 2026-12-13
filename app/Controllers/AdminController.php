<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Database, ValidationException};
use App\Models\{AdminRepository, OrderRepository};
use App\Services\{AccountAccess, AdminService, CartService, CatalogueFilters};

// I used AI explanations and suggestions to help with this part: administrator interface. Every endpoint checks the current database role.
final class AdminController
{
    public function __construct(private ?\PDO $db=null) {}
    private function database(): \PDO { return $this->db??=Database::connect(); }
    private function actor(): ?array
    {
        header('Cache-Control: no-store');
        $user=isset($_SESSION['user_id']) ? AccountAccess::current($this->database()) : null;
        if (!$user) { header('Location: /login',true,303); return null; }
        if ($user['role']!=='admin') { http_response_code(403); echo 'Administrator access is required.'; return null; }
        return $user;
    }
    private function model(): AdminRepository { return new AdminRepository($this->database()); }
    private function service(): AdminService { return new AdminService($this->database()); }
    private function render(string $view,array $data): void
    {
        extract($data,EXTR_SKIP);
        $notice=$_SESSION['admin_notice']??null; unset($_SESSION['admin_notice']);
        require dirname(__DIR__).'/Views/admin/'.$view.'.php';
    }
    public function dashboard(): void
    {
        $user=$this->actor(); if (!$user) return;
        $this->render('dashboard',['title'=>'Administration — Estelley Goldleaf','user'=>$user,'metrics'=>$this->model()->dashboard(),'orders'=>$this->model()->verifiedSales(),'soldItems'=>$this->model()->soldItems()]);
    }
    public function products(): void
    {
        $user=$this->actor(); if (!$user) return;
        $this->render('products',['title'=>'Manage products — Estelley Goldleaf','user'=>$user,'products'=>$this->model()->products()]);
    }
    public function productForm(): void
    {
        $user=$this->actor(); if (!$user) return;
        try { $id=isset($_GET['id']) ? CartService::productId($_GET['id']) : null; }
        catch (ValidationException $error) { http_response_code(404); echo 'Product not found.'; return; }
        $this->productPage($user,$id);
    }
    private function productPage(array $user,?int $id,array $errors=[],?array $input=null): void
    {
        $product=$id===null ? null : $this->model()->product($id);
        if ($id!==null && !$product) { http_response_code(404); echo 'Product not found.'; return; }
        $values=$product??['name'=>'','sku'=>'','slug'=>'','description'=>'','category_id'=>'','is_demo'=>true,'active'=>false];
        $values['price']=$product ? CatalogueFilters::decimal((int)$product['price_minor']) : '';
        if ($input!==null) { $values=array_merge($values,$input); $values['active']=($input['active']??null)==='1'; $values['is_demo']=($input['is_demo']??null)==='1'; }
        foreach (['name','sku','slug','description','category_id','price','initial_stock','version'] as $key) if (isset($values[$key]) && !is_scalar($values[$key])) $values[$key]='';
        $this->render('product_form',['title'=>($id===null?'Add product':'Edit product').' — Estelley Goldleaf','user'=>$user,'product'=>$product,'values'=>$values,
            'categories'=>$this->model()->categories(),'movements'=>$id===null?[]:$this->model()->movements($id),'errors'=>$errors]);
    }
    public function saveProduct(): void
    {
        $user=$this->actor(); if (!$user) return; $id=null;
        try {
            $id=isset($_POST['id']) ? CartService::productId($_POST['id']) : null;
            $saved=$this->service()->saveProduct((int)$user['id'],$_POST,$id);
            $_SESSION['admin_notice']='Product saved. Active products in active categories appear in the shop.';
            header('Location: /admin/product?id='.$saved,true,303);
        } catch (ValidationException $error) { http_response_code(422); $this->productPage($user,$id,$error->errors,$_POST); }
    }
    public function productImage(): void
    {
        $user=$this->actor(); if (!$user) return; $id=null;
        try {
            $id=CartService::productId($_POST['id']??null); $version=CartService::productId($_POST['version']??null);
            $file=is_array($_FILES['image']??null)?$_FILES['image']:[];
            $this->service()->productImage((int)$user['id'],$id,$version,$file,($_POST['remove']??null)==='1');
            $_SESSION['admin_notice']='Product photo updated.';
        } catch (ValidationException $error) { $_SESSION['admin_notice']=implode(' ',$error->errors); }
        header('Location: '.($id?'/admin/product?id='.$id:'/admin/products'),true,303);
    }
    public function stock(): void
    {
        $user=$this->actor(); if (!$user) return; $id=null;
        try { $id=CartService::productId($_POST['id']??null); $this->service()->adjustStock((int)$user['id'],$id,$_POST); $_SESSION['admin_notice']='Stock adjustment recorded.'; }
        catch (ValidationException $error) { $_SESSION['admin_notice']=implode(' ',$error->errors); }
        header('Location: '.($id?'/admin/product?id='.$id:'/admin/products'),true,303);
    }
    public function categories(): void
    {
        $user=$this->actor(); if (!$user) return;
        $this->render('categories',['title'=>'Manage categories — Estelley Goldleaf','user'=>$user,'categories'=>$this->model()->categories()]);
    }
    public function saveCategory(): void
    {
        $user=$this->actor(); if (!$user) return;
        try { $this->service()->saveCategory((int)$user['id'],$_POST); $_SESSION['admin_notice']='Category added.'; }
        catch (ValidationException $error) { $_SESSION['admin_notice']=implode(' ',$error->errors); }
        header('Location: /admin/categories',true,303);
    }
    public function categoryVisibility(): void
    {
        $user=$this->actor(); if (!$user) return;
        try {
            $id=CartService::productId($_POST['id']??null);
            if (!in_array($_POST['active']??null,['0','1'],true)) throw new ValidationException(['category'=>'Choose a valid visibility setting.']);
            $this->service()->categoryVisibility((int)$user['id'],$id,$_POST['active']==='1'); $_SESSION['admin_notice']='Category visibility updated.';
        } catch (ValidationException $error) { $_SESSION['admin_notice']=implode(' ',$error->errors); }
        header('Location: /admin/categories',true,303);
    }
    public function orders(): void
    {
        $user=$this->actor(); if (!$user) return;
        $status=$_GET['status']??'';
        if (!is_string($status)||!in_array($status,['','awaiting_payment','paid','cancelled','expired'],true)) { http_response_code(422); echo 'Choose a valid order status.'; return; }
        $this->render('orders',['title'=>'Manage orders — Estelley Goldleaf','user'=>$user,'orders'=>$this->model()->orders($status),'status'=>$status]);
    }
    public function order(): void
    {
        $user=$this->actor(); if (!$user) return;
        $reference=$_GET['reference']??null;
        if (!is_string($reference)||!preg_match('/^eg-[a-f0-9]{32}$/D',$reference)) { http_response_code(404); echo 'Order not found.'; return; }
        $order=$this->model()->order($reference);
        if (!$order) { http_response_code(404); echo 'Order not found.'; return; }
        $this->render('order',['title'=>'Manage order — Estelley Goldleaf','user'=>$user,'order'=>$order,'items'=>(new OrderRepository($this->database()))->items((int)$order['id'])]);
    }
    public function fulfill(): void
    {
        $user=$this->actor(); if (!$user) return; $reference=$_POST['reference']??null;
        if (!is_string($reference)||!preg_match('/^eg-[a-f0-9]{32}$/D',$reference)) { http_response_code(404); echo 'Order not found.'; return; }
        try {
            $expected=is_string($_POST['expected']??null)?$_POST['expected']:''; $next=is_string($_POST['next']??null)?$_POST['next']:'';
            $this->service()->fulfill((int)$user['id'],$reference,$expected,$next); $_SESSION['admin_notice']='Demonstration fulfilment stage updated.';
        } catch (ValidationException $error) { $_SESSION['admin_notice']=implode(' ',$error->errors); }
        header('Location: /admin/order?'.http_build_query(['reference'=>$reference]),true,303);
    }
}
