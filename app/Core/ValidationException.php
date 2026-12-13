<?php
declare(strict_types=1);
namespace App\Core;

/** I used AI explanations and suggestions to help with this part: exception for safe, customer-facing form errors. */
final class ValidationException extends \RuntimeException
{
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Please check the form.');
    }
}
