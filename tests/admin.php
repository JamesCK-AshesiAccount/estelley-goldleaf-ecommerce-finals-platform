<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: integration tests: administrator access, catalogue edits and verified sales.
ob_start(); require dirname(__DIR__).'/bootstrap.php';
use App\Core\{Config,Database,Security,Router,ValidationException};
use App\Models\{UserRepository,AdminRepository,ProductRepository};
use App\Services\AdminService;
use App\Controllers\AdminController;
$checks=0; $users=[]; $categoryId=null; $products=[]; $failed=false;
function check(bool $condition,string $label): void { global $checks; if (!$condition) throw new RuntimeException('FAIL: '.$label); ++$checks; echo 'PASS: '.$label.PHP_EOL; }
function rejected(callable $action): bool { try { $action(); } catch (ValidationException $error) { return true; } return false; }
function rendered(callable $action): string { ob_start(); $action(); return ob_get_clean(); }
session_save_path(sys_get_temp_dir()); Security::startSession();
$postgres=in_array('--postgres',$argv,true);
try {
    if ($postgres) {
        if (!in_array(Config::get('APP_ENV'),['local','testing'],true)) throw new RuntimeException('Use a development database.');
        $db=Database::connect();
        $query=$db->prepare('SELECT to_regclass(:name)'); $query->execute(['name'=>'estelley.inventory_movements']);
        if (!$query->fetchColumn()) throw new RuntimeException('Apply migration 005 before this test. No fixtures created.');
    } else {
        $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        $db->exec("ATTACH DATABASE ':memory:' AS estelley");
        $db->exec("CREATE TABLE estelley.users (id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT,email TEXT UNIQUE,password_hash TEXT,role TEXT DEFAULT 'customer',status TEXT DEFAULT 'active',created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $db->exec('CREATE TABLE estelley.categories (id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT,slug TEXT UNIQUE,active BOOLEAN DEFAULT true)');
        $db->exec("CREATE TABLE estelley.products (id INTEGER PRIMARY KEY AUTOINCREMENT,category_id INTEGER,image_filename TEXT,sku TEXT UNIQUE,slug TEXT UNIQUE,name TEXT,description TEXT,
            price_minor INTEGER,currency TEXT DEFAULT 'GHS',stock_quantity INTEGER CHECK(stock_quantity>=0),active BOOLEAN DEFAULT false,is_demo BOOLEAN DEFAULT true,version INTEGER DEFAULT 1,created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $db->exec("CREATE TABLE estelley.orders (id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER,reference TEXT UNIQUE,checkout_key TEXT,status TEXT DEFAULT 'awaiting_payment',
            fulfillment_status TEXT DEFAULT 'unfulfilled',kind TEXT DEFAULT 'product',recipient_name TEXT,phone TEXT,address TEXT,city TEXT,region TEXT,delivery_notes TEXT,subtotal_minor INTEGER,
            delivery_fee_minor INTEGER,total_minor INTEGER,currency TEXT DEFAULT 'GHS',is_demo BOOLEAN DEFAULT true,expires_at INTEGER,created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $db->exec('CREATE TABLE estelley.order_items (id INTEGER PRIMARY KEY AUTOINCREMENT,order_id INTEGER,product_id INTEGER,product_name TEXT,sku TEXT,quantity INTEGER,unit_price_minor INTEGER,line_total_minor INTEGER)');
        $db->exec('CREATE TABLE estelley.payments (id INTEGER PRIMARY KEY AUTOINCREMENT,order_id INTEGER UNIQUE,reference TEXT UNIQUE,amount_minor INTEGER,currency TEXT,email TEXT,state TEXT,gateway_status TEXT)');
        $db->exec('CREATE TABLE estelley.payment_events (payment_reference TEXT)');
        $db->exec('CREATE TABLE estelley.inventory_movements (id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER,actor_id INTEGER,quantity_change INTEGER,resulting_quantity INTEGER,reason TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
    }
    $tag='admin-test-'.bin2hex(random_bytes(6)); $userRepo=new UserRepository($db);
    for ($i=0;$i<2;++$i) $users[]=(int)$userRepo->createCustomer('Fictional admin tester',$tag.'-'.$i.'@example.test',password_hash('Fictional password!',PASSWORD_BCRYPT,['cost'=>4]))['id'];
    $promote=$db->prepare("UPDATE estelley.users SET role='admin' WHERE id=?"); $promote->execute([$users[0]]);
    $service=new AdminService($db); $model=new AdminRepository($db); $catalogue=new ProductRepository($db);
    check(rejected(fn()=>$service->saveCategory($users[1],['name'=>'Bad','slug'=>$tag])), 'Customer cannot call administrator write service');
    $service->saveCategory($users[0],['name'=>$tag,'slug'=>$tag]);
    $query=$db->prepare('SELECT id FROM estelley.categories WHERE slug=?'); $query->execute([$tag]); $categoryId=(int)$query->fetchColumn(); $query->closeCursor();
    check($categoryId>0,'Administrator creates a category');
    check(rejected(fn()=>$service->saveCategory($users[0],['name'=>$tag,'slug'=>$tag])),'Duplicate category slug is rejected');
    $input=['name'=>$tag.' <script>alert(1)</script>','sku'=>$tag.'-1','slug'=>$tag.'-1','description'=>"Demonstration equipment.\nSpecifications pending.",
        'category_id'=>(string)$categoryId,'price'=>'95.50','initial_stock'=>'10','active'=>'1','is_demo'=>'1'];
    $id=$service->saveProduct($users[0],$input); $products[]=$id;
    $product=$model->product($id);
    check(rejected(fn()=>$service->productImage($users[1],$id,1,[],true)),'Customer cannot alter product photo through the service');
    check(rejected(fn()=>$service->productImage($users[0],$id,999,[],true)),'Stale photo action is rejected');
    check(rejected(fn()=>$service->productImage($users[0],$id,1,['error'=>UPLOAD_ERR_OK,'tmp_name'=>__FILE__])),'Local file cannot masquerade as HTTP upload');
    check((int)$product['price_minor']===9550 && (int)$product['stock_quantity']===10,'Product creation stores exact price and initial stock');
    check(count($model->movements($id))===1,'Initial stock entry records an administrator movement');
    check(rejected(fn()=>$service->saveProduct($users[0],$input)) && count($model->movements($id))===1,'Duplicate SKU or URL returns a form error without a second stock entry');
    check($catalogue->bySlug($input['slug'])!==null,'Active product becomes visible in the customer catalogue');
    $edit=$input+['version'=>'1']; $edit['name']=$tag.' Revised product'; $edit['initial_stock']='999';
    $service->saveProduct($users[0],$edit,$id);
    check((int)$model->product($id)['stock_quantity']===10 && (int)$model->product($id)['version']===2,'Ordinary product edit preserves stock and advances version');
    check(rejected(fn()=>$service->saveProduct($users[0],$edit,$id)),'Old edit form cannot overwrite a newer version');
    $service->adjustStock($users[0],$id,['quantity_change'=>'5','reason'=>'Fictional replenishment']);
    $service->adjustStock($users[0],$id,['quantity_change'=>'-2','reason'=>'Fictional stock correction']);
    check((int)$model->product($id)['stock_quantity']===13 && count($model->movements($id))===3,'Positive and negative adjustments change stock and leave an audit trail');
    check(rejected(fn()=>$service->adjustStock($users[0],$id,['quantity_change'=>'-14','reason'=>'Too much removal'])) && (int)$model->product($id)['stock_quantity']===13,'Negative-stock adjustment rolls back');
    check(rejected(fn()=>$service->adjustStock($users[0],$id,['quantity_change'=>'0','reason'=>'No stock change'])),'Zero stock change is rejected');
    $service->adjustStock($users[0],$id,['quantity_change'=>'-13','reason'=>'Fictional full stock removal']);
    check((int)$model->product($id)['stock_quantity']===0,'Stock can be adjusted to exactly zero');
    $service->adjustStock($users[0],$id,['quantity_change'=>'13','reason'=>'Restore fictional test stock']);
    foreach ([['price'=>'-1'],['slug'=>'Bad slug'],['category_id'=>'0'],['name'=>['bad']],['active'=>['1']]] as $bad) check(rejected(fn()=>$service->saveProduct($users[0],array_replace($input,$bad))), 'Invalid product input is rejected');
    $service->categoryVisibility($users[0],$categoryId,false);
    check($catalogue->bySlug($input['slug'])===null,'Hidden category hides its product from customers');
    $service->categoryVisibility($users[0],$categoryId,true);
    $edit=array_replace($input,['version'=>(string)$model->product($id)['version']]); unset($edit['active']); $service->saveProduct($users[0],$edit,$id);
    check($catalogue->bySlug($input['slug'])===null,'Administrator can hide a product without deleting it');
    $secondary=$service->saveProduct($users[0],array_replace($input,['name'=>$tag.' Second product','sku'=>$tag.'-2','slug'=>$tag.'-2','initial_stock'=>'0','price'=>'25.00'])); $products[]=$secondary;
    $baseline=$model->dashboard(); $orderRefs=[];
    $insert=$db->prepare("INSERT INTO estelley.orders (user_id,reference,checkout_key,status,recipient_name,phone,address,city,region,delivery_notes,subtotal_minor,delivery_fee_minor,total_minor,expires_at)
        VALUES (:user,:reference,:key,:status,'Fictional admin recipient','0200000000','Fictional test address','Accra','Greater Accra','',10000,3000,13000,:expires) RETURNING id");
    for ($i=0;$i<3;++$i) {
        $ref='eg-'.bin2hex(random_bytes(16)); $orderRefs[]=$ref;
        $insert->execute(['user'=>$users[1],'reference'=>$ref,'key'=>bin2hex(random_bytes(32)),'status'=>'paid','expires'=>time()+1200]);
        $orderId=(int)$insert->fetchColumn(); $insert->closeCursor();
        $payment=$db->prepare("INSERT INTO estelley.payments (order_id,reference,amount_minor,currency,email,state,gateway_status) VALUES (:order,:reference,13000,'GHS',:email,:state,'success')");
        $payment->execute(['order'=>$orderId,'reference'=>'egpay-'.bin2hex(random_bytes(16)),'email'=>$tag.'-1@example.test','state'=>['success','review','pending'][$i]]);
        if ($i===0) {
            $item=$db->prepare('INSERT INTO estelley.order_items (order_id,product_id,product_name,sku,quantity,unit_price_minor,line_total_minor) VALUES (:order,:product,:name,:sku,:quantity,2500,:total)');
            foreach ([[$id,1],[$secondary,3]] as [$lineId,$qty]) $item->execute(['order'=>$orderId,'product'=>$lineId,'name'=>'Fictional line','sku'=>$tag,'quantity'=>$qty,'total'=>2500*$qty]);
        } else {
            $item=$db->prepare('INSERT INTO estelley.order_items (order_id,product_id,product_name,sku,quantity,unit_price_minor,line_total_minor) VALUES (:order,:product,:name,:sku,4,2500,10000)');
            $item->execute(['order'=>$orderId,'product'=>$id,'name'=>'Unverified fictional line','sku'=>$tag]);
        }
    }
    $sales=$model->dashboard();
    check((int)$sales['revenue']-(int)$baseline['revenue']===13000 && (int)$sales['paid_orders']-(int)$baseline['paid_orders']===1,'Sales dashboard counts only verified successful paid orders');
    check($sales['units']-$baseline['units']===4,'Multiple order items increase units without multiplying order revenue');
    check($sales['review']-$baseline['review']===1,'Review payments are flagged separately');
    $sold=array_column($model->soldItems(),null,'product_id');
    check((int)$sold[$id]['units_sold']===1 && (int)$sold[$secondary]['units_sold']===3,'Items-sold report excludes pending and review lines');
    check((int)$sold[$id]['paid_orders']===1 && (int)$sold[$secondary]['paid_orders']===1,'Items-sold report counts distinct paid orders per product');
    check((int)$sold[$id]['sales_minor']===2500 && (int)$sold[$secondary]['sales_minor']===7500,'Item sales use saved order-line totals and exclude delivery');
    $priceChange=$db->prepare('UPDATE estelley.products SET price_minor=99999 WHERE id=?'); $priceChange->execute([$id]);
    check((int)array_column($model->soldItems(),null,'product_id')[$id]['sales_minor']===2500,'Later catalogue price change does not rewrite historical item sales');
    check(rejected(fn()=>$service->fulfill($users[0],$orderRefs[1],'unfulfilled','processing')),'Unverified or review payment cannot be fulfilled');
    check(rejected(fn()=>$service->fulfill($users[0],$orderRefs[0],'unfulfilled','delivered')),'Fulfilment cannot skip stages');
    foreach (['unfulfilled'=>'processing','processing'=>'dispatched','dispatched'=>'delivered'] as $expected=>$next) $service->fulfill($users[0],$orderRefs[0],$expected,$next);
    check($model->order($orderRefs[0])['fulfillment_status']==='delivered','Verified order moves through valid fulfilment stages');
    check(rejected(fn()=>$service->fulfill($users[0],$orderRefs[0],'unfulfilled','processing')),'Stale fulfilment action cannot overwrite current state');
    $controller=new AdminController($db); $router=new Router(); $register=require dirname(__DIR__).'/routes/admin.php'; $register($router,$controller);
    $_SESSION['user_id']=$users[1]; $_POST=['_token'=>Security::csrfToken()]; $_GET=[];
    foreach (['GET'=>['/admin','/admin/products','/admin/product','/admin/categories','/admin/orders','/admin/order'],
        'POST'=>['/admin/products/image','/admin/products/save','/admin/products/stock','/admin/categories/save','/admin/categories/visibility','/admin/orders/fulfill']] as $method=>$paths) {
        foreach ($paths as $path) { rendered(fn()=>$router->dispatch($method,$path)); check(http_response_code()===403,'Customer is denied '.$method.' '.$path); }
    }
    $_SESSION['user_id']=$users[0]; $_POST=[];
    rendered(fn()=>$router->dispatch('POST','/admin/products/save'));
    check(http_response_code()===403,'Administrator write still requires CSRF');
    http_response_code(200); $page=rendered(fn()=>$controller->dashboard());
    check(http_response_code()===200 && str_contains($page,'Sales dashboard.') && str_contains($page,'Test-mode reporting.'),'Administrator dashboard renders explicitly labelled test sales');
    check(str_contains($page,'Items sold') && str_contains($page,$tag.'-1') && str_contains($page,'&lt;script&gt;') && !str_contains($page,'<script>alert'),'Item-sales table renders SKU and escaped product names');
    rendered(fn()=>$router->dispatch('POST','/admin/products/image')); check(http_response_code()===403,'Photo action requires CSRF');
    $page=rendered(fn()=>$controller->products()); check(str_contains($page,'&lt;script&gt;')&&!str_contains($page,'<script>alert'),'Administrator product list renders escaped saved data');
    $_GET=['id'=>(string)$id]; $page=rendered(fn()=>$controller->productForm()); check(str_contains($page,'name="version"') && str_contains($page,'Adjust available stock'),'Product form provides version and separate stock action');
    $revoke=$db->prepare("UPDATE estelley.users SET role='customer' WHERE id=?"); $revoke->execute([$users[0]]);
    rendered(fn()=>$controller->dashboard()); check(http_response_code()===403,'Revoked administrator loses access on the next request');
    $disable=$db->prepare("UPDATE estelley.users SET role='admin',status='disabled' WHERE id=?"); $disable->execute([$users[0]]);
    $page=rendered(fn()=>$controller->dashboard()); check(http_response_code()===303 && !isset($_SESSION['user_id']) && !str_contains($page,'Items sold'),'Disabled administrator loses session access and receives no sales data');
    unset($_SESSION['user_id']); rendered(fn()=>$controller->dashboard()); check(http_response_code()===303,'Guest admin access redirects to login');
    echo "Completed {$checks} administrator checks on ".($postgres?'PostgreSQL':'isolated SQLite').". No payment API called.\n";
} catch (Throwable $error) {
    $failed=true; if (isset($db)&&$db->inTransaction()) $db->rollBack();
    fwrite(STDERR,$error instanceof PDOException?"Administrator test failed (PDOException). Check migration 005 and private configuration.\n":$error->getMessage()."\n");
} finally {
    if (isset($db)&&$users) {
        try {
            $db->beginTransaction();
            foreach ($users as $userId) foreach (['DELETE FROM estelley.payment_events WHERE payment_reference IN (SELECT p.reference FROM estelley.payments p JOIN estelley.orders o ON o.id=p.order_id WHERE o.user_id=?)',
                'DELETE FROM estelley.payments WHERE order_id IN (SELECT id FROM estelley.orders WHERE user_id=?)','DELETE FROM estelley.order_items WHERE order_id IN (SELECT id FROM estelley.orders WHERE user_id=?)',
                'DELETE FROM estelley.orders WHERE user_id=?','DELETE FROM estelley.inventory_movements WHERE actor_id=?'] as $sql) { $q=$db->prepare($sql); $q->execute([$userId]); }
            foreach ($products as $id) { $q=$db->prepare('DELETE FROM estelley.products WHERE id=?'); $q->execute([$id]); }
            if ($categoryId!==null) { $q=$db->prepare('DELETE FROM estelley.categories WHERE id=?'); $q->execute([$categoryId]); }
            foreach ($users as $id) { $q=$db->prepare('DELETE FROM estelley.users WHERE id=?'); $q->execute([$id]); }
            $db->commit(); echo "Fictional administrator fixtures removed.\n";
        } catch (Throwable $error) { if ($db->inTransaction()) $db->rollBack(); $failed=true; fwrite(STDERR,"Administrator fixture cleanup failed. Inspect before retrying.\n"); }
    }
    $_SESSION=[]; session_destroy(); ob_end_flush();
}
exit($failed?1:0);
