<?php
declare(strict_types=1);
namespace App\Services;

// AI-assisted boundary: tests can substitute a gateway without making payments.
interface PaymentGateway
{
    public function initialize(array $payload): array;
    public function verify(string $reference): array;
}
