<?php
declare(strict_types=1);
// I used AI explanations and suggested code for scoped submission preparation: preserve images; hide two inspected test fixtures.
require dirname(__DIR__).'/bootstrap.php';
use App\Core\{Config,Database};
use App\Services\ProductImage;
if (!in_array(Config::get('APP_ENV'),['local','testing'],true)) exit("Run with private local configuration only.\n");
$apply=in_array('--apply',$argv,true);
try {
    $db=Database::connect();
    $images=$db->query('SELECT image_filename FROM estelley.products WHERE image_filename IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);
    $available=array_values(array_filter($images,fn($filename)=>ProductImage::path($filename)!==null));
    $q=$db->prepare('SELECT id FROM estelley.products WHERE slug IN (?,?)');
    $slugs=['order-test-a2f8dc1a0cc8-0','order-test-a2f8dc1a0cc8-1'];$q->execute($slugs);$fixtures=$q->fetchAll(PDO::FETCH_COLUMN);
    echo 'Local photos available to preserve: '.count($available).'; inspected test products to hide: '.count($fixtures).".\n";
    if (!$apply) exit("Inspection only. Use --apply after migration 009 to save photos and hide these fixtures.\n");
    $db->beginTransaction();
    foreach ($available as $filename) ProductImage::persist($db,$filename);
    $q=$db->prepare('UPDATE estelley.products SET active=false,version=version+1 WHERE slug IN (?,?)');$q->execute($slugs);
    $q=$db->prepare('UPDATE estelley.categories SET active=false WHERE slug=?');$q->execute(['order-test-a2f8dc1a0cc8']);
    $db->commit();
    echo "Photos preserved in PostgreSQL. Inspected test listings hidden; no orders or customer records deleted.\n";
} catch (Throwable $error) {
    if (isset($db)&&$db->inTransaction()) $db->rollBack();
    fwrite(STDERR,'Preparation failed ('.get_class($error)."). Check migration 009 and local connection configuration.\n");exit(1);
}
