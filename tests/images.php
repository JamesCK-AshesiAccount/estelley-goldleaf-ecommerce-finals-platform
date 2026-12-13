<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: media safety checks; all generated images are fictional test fixtures.
ob_start(); require dirname(__DIR__).'/bootstrap.php';
use App\Services\ProductImage;
use App\Core\ValidationException;
$source=tempnam(sys_get_temp_dir(),'estelley-image-'); $saved=[]; $checks=0;
function imageCheck(bool $ok,string $label): void { global $checks; if (!$ok) throw new RuntimeException($label); ++$checks; echo 'PASS: '.$label.PHP_EOL; }
function imageRejected(string $source): bool { try { $name=ProductImage::store($source); unlink(ProductImage::path($name)); return false; } catch (ValidationException $error) { return true; } }
try {
    foreach (['png','jpeg'] as $format) {
        $image=imagecreatetruecolor(40,30); $function='image'.$format; $function($image,$source); imagedestroy($image);
        $name=ProductImage::store($source); $saved[]=$name; $path=ProductImage::path($name);
        imageCheck(preg_match('/^[a-f0-9]{32}\.jpg$/D',$name)===1,'Random safe filename for '.$format);
        imageCheck((new finfo(FILEINFO_MIME_TYPE))->file($path)==='image/jpeg','Fresh JPEG generated from '.$format);
        imageCheck(getimagesize($path)[0]===40,'Image proportions retained for '.$format);
    }
    $image=imagecreatetruecolor(2000,1000); imagepng($image,$source); imagedestroy($image);
    $name=ProductImage::store($source); $saved[]=$name; $dimensions=getimagesize(ProductImage::path($name));
    imageCheck($dimensions[0]===1600&&$dimensions[1]===800,'Large photo resizes without distortion');
    foreach (['<?php echo "unsafe"; ?>','<svg xmlns="http://www.w3.org/2000/svg"></svg>','not an image',''] as $data) { file_put_contents($source,$data); imageCheck(imageRejected($source),'Non-raster or empty file rejected'); }
    file_put_contents($source,str_repeat('x',4*1024*1024+1)); imageCheck(imageRejected($source),'Oversized upload rejected');
    imageCheck(ProductImage::path('../../.env')===null,'Path traversal rejected');
    imageCheck(ProductImage::path(str_repeat('a',32).'.php')===null,'Executable extension rejected');
    imageCheck(ProductImage::path(str_repeat('a',32).'.jpg')===null,'Missing image rejected');
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec("ATTACH DATABASE ':memory:' AS estelley");
    $db->exec('CREATE TABLE estelley.product_images (filename TEXT PRIMARY KEY,content_base64 TEXT NOT NULL)');
    ProductImage::persist($db,$saved[0]);
    $original=file_get_contents(ProductImage::path($saved[0]));
    unlink(ProductImage::path($saved[0]));
    $restored=ProductImage::path($saved[0],$db);
    imageCheck($restored!==null&&file_get_contents($restored)===$original,'Durable image restores identical JPEG after local cache loss');
    $badFilename=str_repeat('b',32).'.jpg';
    $bad=$db->prepare('INSERT INTO estelley.product_images VALUES (?,?)');$bad->execute([$badFilename,base64_encode('<?php unsafe ?>')]);
    imageCheck(ProductImage::path($badFilename,$db)===null,'Invalid durable image bytes cannot become a cached executable');
    $db->exec('CREATE TABLE estelley.categories (id INTEGER,active BOOLEAN)');
    $db->exec('CREATE TABLE estelley.products (id INTEGER,category_id INTEGER,active BOOLEAN,image_filename TEXT)');
    $db->exec('INSERT INTO estelley.categories VALUES (1,1)');
    $q=$db->prepare('INSERT INTO estelley.products VALUES (1,1,1,?)'); $q->execute([$saved[0]]);
    $controller=new \App\Controllers\ProductImageController($db); $_SESSION=[]; $_GET=['id'=>'1'];
    ob_start(); $controller->show(); $bytes=ob_get_clean(); imageCheck(str_starts_with($bytes,"\xff\xd8"),'Visible product serves JPEG bytes');
    $db->exec('UPDATE estelley.products SET active=0'); http_response_code(200);
    ob_start(); $controller->show(); $bytes=ob_get_clean(); imageCheck(http_response_code()===404&&$bytes==='','Hidden product image denied to guest');
    $db->exec('UPDATE estelley.products SET active=1'); $db->exec('UPDATE estelley.categories SET active=0'); http_response_code(200);
    ob_start(); $controller->show(); $bytes=ob_get_clean(); imageCheck(http_response_code()===404&&$bytes==='','Hidden category image denied to guest');
    $_GET=['id'=>'../../.env']; http_response_code(200); ob_start(); $controller->show(); ob_end_clean(); imageCheck(http_response_code()===404,'Malformed product image identifier rejected');
    echo 'Completed '.$checks.' isolated image checks. Browser multipart upload remains to verify.'.PHP_EOL;
} finally { foreach ($saved as $name) if ($path=ProductImage::path($name)) unlink($path); unlink($source); ob_end_flush(); }
