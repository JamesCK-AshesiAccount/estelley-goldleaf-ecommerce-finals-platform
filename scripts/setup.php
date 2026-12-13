<?php
declare(strict_types=1);
/** I used AI explanations and suggestions to help with this part: local-only configuration creation. Never prints generated secrets. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$path = $root . '/.env';
$handle = @fopen($path, 'x');
if ($handle === false) {
    fwrite(STDERR, "Configuration already exists or cannot be created. Nothing was overwritten.\n");
    exit(1);
}
chmod($path, 0600);
$example = file_get_contents($root . '/.env.example');
$contents = str_replace("APP_KEY=\n", 'APP_KEY=' . bin2hex(random_bytes(32)) . "\n", $example);
if (fwrite($handle, $contents) !== strlen($contents)) {
    fclose($handle);
    fwrite(STDERR, "Configuration write failed; inspect the local file before retrying.\n");
    exit(1);
}
fclose($handle);
echo "Local configuration created. Enter database settings in .env privately; do not share its contents.\n";
