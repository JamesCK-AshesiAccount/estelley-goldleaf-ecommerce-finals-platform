<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\ValidationException;

// I used AI explanations and suggestions to help with this part: image sanitisation. Never use a client filename as a storage path.
final class ProductImage
{
    public static function directory(): string { return dirname(__DIR__,2).'/storage/product-images'; }
    public static function store(string $source, ?\PDO $db=null): string
    {
        $size=is_file($source)?filesize($source):0;
        if (!$size || $size>4*1024*1024) throw new ValidationException(['image'=>'Choose an image no larger than 4 MB.']);
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($source);
        if (!in_array($mime,['image/jpeg','image/png','image/webp'],true)) throw new ValidationException(['image'=>'Choose a JPEG, PNG or WebP image.']);
        $info=@getimagesize($source);
        if (!$info || $info[0]<1 || $info[1]<1 || $info[0]>6000 || $info[1]>6000 || $info[0]*$info[1]>12000000) throw new ValidationException(['image'=>'Image dimensions must fit within 6000 pixels per side and 12 megapixels.']);
        if (!extension_loaded('gd')) throw new ValidationException(['image'=>'Image processing is unavailable on this server.']);
        $image=@imagecreatefromstring(file_get_contents($source));
        if (!$image) throw new ValidationException(['image'=>'The image could not be read.']);
        $scale=min(1,1600/max($info[0],$info[1])); $width=max(1,(int)round($info[0]*$scale)); $height=max(1,(int)round($info[1]*$scale));
        $clean=imagecreatetruecolor($width,$height);
        imagefill($clean,0,0,imagecolorallocate($clean,255,255,255));
        imagecopyresampled($clean,$image,0,0,0,0,$width,$height,$info[0],$info[1]);
        $directory=self::directory();
        if (!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory)) throw new \RuntimeException('Image storage unavailable.');
        $filename=bin2hex(random_bytes(16)).'.jpg';
        try {
            if (!imagejpeg($clean,$directory.'/'.$filename,85)) throw new \RuntimeException('Image save failed.');
            chmod($directory.'/'.$filename,0600);
        } finally { imagedestroy($image); imagedestroy($clean); }
        if ($db) {
            try { self::persist($db,$filename); }
            catch (\Throwable $error) { unlink($directory.'/'.$filename); throw $error; }
        }
        return $filename;
    }
    public static function path(string $filename, ?\PDO $db=null): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.jpg$/D',$filename)) return null;
        $path=self::directory().'/'.$filename;
        if (!is_file($path) && $db) {
            try {
                $query=$db->prepare('SELECT content_base64 FROM estelley.product_images WHERE filename=?');
                $query->execute([$filename]); $encoded=$query->fetchColumn();
                if (is_string($encoded) && strlen($encoded)<=8388608) {
                    $bytes=base64_decode($encoded,true);
                    if (is_string($bytes) && str_starts_with($bytes,"\xff\xd8\xff")) {
                        if (!is_dir(self::directory())) mkdir(self::directory(),0700,true);
                        file_put_contents($path,$bytes,LOCK_EX); chmod($path,0600);
                    }
                }
            } catch (\PDOException $error) { error_log('[Estelley] Durable image unavailable.'); }
        }
        return is_file($path)?$path:null;
    }
    public static function persist(\PDO $db,string $filename): void
    {
        $path=self::path($filename);
        if (!$path) throw new \RuntimeException('Photo source is missing.');
        $bytes=file_get_contents($path);
        if (!is_string($bytes) || !str_starts_with($bytes,"\xff\xd8\xff")) throw new \RuntimeException('Photo is not a sanitised JPEG.');
        $query=$db->prepare('INSERT INTO estelley.product_images (filename,content_base64) VALUES (?,?) ON CONFLICT (filename) DO UPDATE SET content_base64=EXCLUDED.content_base64');
        $query->execute([$filename,base64_encode($bytes)]);
    }

}
