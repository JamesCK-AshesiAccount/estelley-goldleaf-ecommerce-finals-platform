<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Config;

// I used AI explanations and suggestions to help with this part: server-only API client. Live keys are deliberately rejected.
final class PaystackClient implements PaymentGateway
{
    private string $key;
    public function __construct(?string $key = null)
    {
        $this->key = $key ?? Config::get('PAYSTACK_SECRET_KEY');
        if (!str_starts_with($this->key, 'sk_test_') || strlen($this->key) < 12) throw new \RuntimeException('Configure a Paystack test secret key.');
    }

    public static function checkoutUrl(mixed $url): bool
    {
        if (!is_string($url) || preg_match('/[\r\n]/', $url)) return false;
        $parts = parse_url($url);
        return is_array($parts) && ($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === 'checkout.paystack.com'
            && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port']) && ($parts['path'] ?? '') !== '';
    }

    public static function callbackUrl(): string
    {
        $base = rtrim(Config::get('APP_URL'), '/');
        $parts = parse_url($base);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || !isset($parts['host'])) throw new \RuntimeException('Configure APP_URL.');
        $local = Config::get('APP_ENV') === 'local' && in_array($parts['host'], ['localhost', '127.0.0.1', '[::1]'], true);
        if (($parts['scheme'] ?? '') !== 'https' && !(($parts['scheme'] ?? '') === 'http' && $local)) throw new \RuntimeException('HTTPS callback is required outside local development.');
        return $base . '/payments/callback';
    }

    public function initialize(array $payload): array { return $this->request('initialize', $payload); }
    public function verify(string $reference): array
    {
        if (!preg_match('/^egpay-[a-f0-9]{32}$/D', $reference)) throw new \RuntimeException('Invalid payment reference.');
        return $this->request('verify/' . rawurlencode($reference));
    }

    private function request(string $path, ?array $payload = null): array
    {
        $handle = curl_init('https://api.paystack.co/transaction/' . $path);
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->key, 'Content-Type: application/json', 'Accept: application/json']]);
        if ($payload !== null) curl_setopt_array($handle, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR)]);
        $body = curl_exec($handle); $http = curl_getinfo($handle, CURLINFO_HTTP_CODE); curl_close($handle);
        if (!is_string($body) || $http !== 200) throw new \RuntimeException('Paystack request could not be confirmed. Verify before trying another payment.');
        $response = json_decode($body, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        if (!is_array($response) || ($response['status'] ?? false) !== true || !is_array($response['data'] ?? null)) throw new \RuntimeException('Unexpected gateway response.');
        return $response['data'];
    }
}
