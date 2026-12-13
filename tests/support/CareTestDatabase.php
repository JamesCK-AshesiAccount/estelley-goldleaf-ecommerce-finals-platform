<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: isolated fixture database. PostgreSQL tests use the actual migrations instead.
function careTestDatabase(): PDO
{
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec("ATTACH DATABASE ':memory:' AS estelley");
    $db->exec("CREATE TABLE estelley.users (id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT,email TEXT UNIQUE,password_hash TEXT,role TEXT DEFAULT 'customer',status TEXT DEFAULT 'active',created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
    $db->exec("CREATE TABLE estelley.orders (id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER,reference TEXT UNIQUE,checkout_key TEXT,status TEXT DEFAULT 'awaiting_payment',
        recipient_name TEXT,phone TEXT,address TEXT,city TEXT,region TEXT,delivery_notes TEXT,subtotal_minor INTEGER,delivery_fee_minor INTEGER,total_minor INTEGER,
        currency TEXT DEFAULT 'GHS',is_demo BOOLEAN DEFAULT true,expires_at INTEGER,kind TEXT DEFAULT 'product',order_summary TEXT DEFAULT 'Product purchase',
        fulfillment_status TEXT DEFAULT 'unfulfilled',created_at TEXT DEFAULT CURRENT_TIMESTAMP,UNIQUE(user_id,checkout_key))");
    $db->exec("CREATE TABLE estelley.products (id INTEGER PRIMARY KEY,category_id INTEGER,name TEXT,sku TEXT,price_minor INTEGER,active BOOLEAN,stock_quantity INTEGER)");
    $db->exec('CREATE TABLE estelley.order_items (id INTEGER PRIMARY KEY,order_id INTEGER,product_id INTEGER,product_name TEXT,sku TEXT,quantity INTEGER,line_total_minor INTEGER)');
    $db->exec("CREATE TABLE estelley.payments (id INTEGER PRIMARY KEY AUTOINCREMENT,order_id INTEGER UNIQUE,reference TEXT UNIQUE,amount_minor INTEGER,currency TEXT,email TEXT,
        state TEXT DEFAULT 'initializing',authorization_url TEXT,gateway_id TEXT UNIQUE,gateway_status TEXT,verified_at INTEGER,created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
    $db->exec('CREATE TABLE estelley.payment_events (event_key TEXT PRIMARY KEY,payment_reference TEXT,processed BOOLEAN DEFAULT false,received_at INTEGER)');
    $db->exec('CREATE TABLE estelley.care_services (id INTEGER PRIMARY KEY AUTOINCREMENT,slug TEXT UNIQUE,name TEXT,description TEXT,active BOOLEAN DEFAULT true)');
    $db->exec('CREATE TABLE estelley.care_prices (service_id INTEGER,tier TEXT,price_minor INTEGER,PRIMARY KEY(service_id,tier))');
    $db->exec("CREATE TABLE estelley.care_requests (id INTEGER PRIMARY KEY AUTOINCREMENT,reference TEXT UNIQUE,user_id INTEGER,service_id INTEGER,kind TEXT,organisation TEXT DEFAULT '',tier TEXT,
        arrangement TEXT,preferred_date TEXT,contact_name TEXT,phone TEXT,address TEXT,city TEXT,details TEXT DEFAULT '',status TEXT DEFAULT 'requested',
        standard_price_minor INTEGER,requested_visits INTEGER,estimate_rate_minor INTEGER,estimated_total_minor INTEGER,quoted_price_minor INTEGER,proposal TEXT,confirmed_start INTEGER,valid_until INTEGER,reviewed_by INTEGER,reviewed_at INTEGER,order_id INTEGER UNIQUE,version INTEGER DEFAULT 1,created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
    return $db;
}
