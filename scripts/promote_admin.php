<?php
declare(strict_types=1);
// I used AI explanations and suggestions to help with this part: local setup. There is no public role-selection or admin-signup endpoint.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/bootstrap.php';
if (!in_array(App\Core\Config::get('APP_ENV'),['local','testing'],true)) { fwrite(STDERR,"Use an authorised administrator provisioning process in production.\n"); exit(1); }
echo "Enter the email of your existing Estelley account to enable administrator access: ";
$email=strtolower(trim((string)fgets(STDIN)));
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { fwrite(STDERR,"Enter a valid existing account email.\n"); exit(1); }
try {
    $db=App\Core\Database::connect();
    $query=$db->prepare("UPDATE estelley.users SET role='admin' WHERE email=:email AND status='active' RETURNING id");
    $query->execute(['email'=>$email]);
    if ($query->fetchColumn()===false) { fwrite(STDERR,"No active account matched. Register through the site first.\n"); exit(1); }
    echo "Administrator access enabled. Refresh /account or open /admin while signed in.\n";
} catch (Throwable $error) { fwrite(STDERR,"Administrator setup failed. Check private database configuration.\n"); exit(1); }
