<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: route map, shared by the web entry point and access-control tests.
return static function (App\Core\Router $router, App\Controllers\AdminController $admin): void {
    foreach (['/admin'=>'dashboard','/admin/products'=>'products','/admin/product'=>'productForm','/admin/categories'=>'categories','/admin/orders'=>'orders','/admin/order'=>'order'] as $path=>$method) $router->add('GET',$path,[$admin,$method]);
    foreach (['/admin/products/image'=>'productImage','/admin/products/save'=>'saveProduct','/admin/products/stock'=>'stock','/admin/categories/save'=>'saveCategory','/admin/categories/visibility'=>'categoryVisibility','/admin/orders/fulfill'=>'fulfill'] as $path=>$method) $router->add('POST',$path,[$admin,$method]);
};
