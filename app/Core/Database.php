<?php
declare(strict_types=1);
namespace App\Core;
use PDO;

/** I used AI explanations and suggestions to help with this part: PDO factory. Never send credentials or connection errors to a page. */
final class Database
{
    public static function connect(): PDO
    {
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $key) {
            if (Config::get($key) === '') throw new \RuntimeException('Database configuration is incomplete.');
        }
        $port = Config::get('DB_PORT', '5432');
        if (!ctype_digit($port) || (int)$port < 1 || (int)$port > 65535) {
            throw new \RuntimeException('Invalid database port.');
        }
        $sslMode = Config::get('DB_SSLMODE', 'verify-full');
        if (!in_array($sslMode, ['require', 'verify-ca', 'verify-full'], true)) {
            throw new \RuntimeException('Encrypted database transport is required.');
        }
        $parts = ['host' => Config::get('DB_HOST'), 'port' => $port,
            'dbname' => Config::get('DB_NAME'), 'sslmode' => $sslMode, 'connect_timeout' => '10'];
        if (Config::get('DB_SSLROOTCERT') !== '') {
            $parts['sslrootcert'] = Config::get('DB_SSLROOTCERT');
            putenv('PGSSLROOTCERT='.Config::get('DB_SSLROOTCERT'));
        }
        $dsn = 'pgsql:';
        foreach ($parts as $key => $value) {
            if (preg_match('/[;\r\n\x00]/', $value)) throw new \RuntimeException('Invalid database configuration.');
            $dsn .= $key . '=' . $value . ';';
        }
        try {
        return new PDO($dsn, Config::get('DB_USER'), Config::get('DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        } catch (\PDOException $error) {
            // Log only an allowlisted category, never the message or connection values.
            $category = 'unclassified';
            foreach (['could not translate host name'=>'dns', 'name or service not known'=>'dns',
                'password authentication failed'=>'authentication', 'tenant or user not found'=>'pooler-account',
                'certificate verify failed'=>'certificate', 'root certificate'=>'certificate-file',
                'connection timed out'=>'timeout', 'network is unreachable'=>'network',
                'connection refused'=>'refused', 'permission denied'=>'permissions'] as $text=>$label) {
                if (stripos($error->getMessage(), $text)!==false) { $category=$label; break; }
            }
            error_log('[Estelley] Database connection failed: '.$category);
            if ($category === 'certificate-file' || $category === 'certificate') {
                $certificate = Config::get('DB_SSLROOTCERT');
                error_log('[Estelley] CA file present='.(is_file($certificate)?'yes':'no').' readable='.(is_readable($certificate)?'yes':'no'));
            }
            throw $error;
        }
    }
}
