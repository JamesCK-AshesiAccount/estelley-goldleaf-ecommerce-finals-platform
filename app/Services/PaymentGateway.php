<?php
declare(strict_types=1);
namespace App\Services;

// I used AI explanations and suggestions to help with this part: boundary: tests can substitute a gateway without making payments.
interface PaymentGateway
{
    public function initialize(array $payload): array;
    public function verify(string $reference): array;
}
