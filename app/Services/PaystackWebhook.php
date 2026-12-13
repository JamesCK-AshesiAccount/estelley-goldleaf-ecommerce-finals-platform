<?php
declare(strict_types=1);
namespace App\Services;
use App\Models\PaymentRepository;

// I used AI explanations and suggestions to help with this part: signature verification and durable event queuing. No raw card payload is saved.
final class PaystackWebhook
{
    public static function valid(string $body, ?string $modern, ?string $legacy, string $testKey, string $signingSecret, ?int $now = null): bool
    {
        if (!str_starts_with($testKey, 'sk_test_')) return false;
        if ($modern !== null) {
            if (!str_starts_with($signingSecret, 'whsec_') || strlen($modern) > 8192) return false;
            $timestamp = null; $signatures = [];
            foreach (explode(',', $modern) as $part) {
                $parts = explode('=', trim($part), 2);
                if (count($parts) !== 2) continue;
                if ($parts[0] === 't') { if ($timestamp !== null || !preg_match('/^[0-9]{1,12}$/D', $parts[1])) return false; $timestamp = $parts[1]; }
                if ($parts[0] === 'v1') { $entry = explode(':', $parts[1], 2); if (count($entry) === 2 && preg_match('/^whk_[a-zA-Z0-9]+$/D', $entry[0]) && preg_match('/^[a-f0-9]{128}$/D', $entry[1])) $signatures[] = $entry[1]; }
            }
            if ($timestamp === null || abs(($now ?? time()) - (int)$timestamp) > 300) return false;
            $expected = hash_hmac('sha512', $timestamp . '.' . $body, $signingSecret);
            foreach ($signatures as $signature) if (hash_equals($expected, $signature)) return true;
            return false;
        }
        return is_string($legacy) && preg_match('/^[a-f0-9]{128}$/D', $legacy) && hash_equals(hash_hmac('sha512', $body, $testKey), $legacy);
    }

    public static function queue(string $body, PaymentRepository $payments): void
    {
        $event = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($event) || ($event['event'] ?? '') !== 'charge.success' || ($event['data']['domain'] ?? '') !== 'test') return;
        $reference = $event['data']['reference'] ?? null;
        if (!is_string($reference) || !preg_match('/^egpay-[a-f0-9]{32}$/D', $reference) || !$payments->byReference($reference)) return;
        $payments->queue(hash('sha256', $body), $reference);
    }
}
