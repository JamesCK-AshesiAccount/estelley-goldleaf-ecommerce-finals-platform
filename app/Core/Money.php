<?php
declare(strict_types=1);
namespace App\Core;

// I used AI explanations and suggestions to help with this part: keep money in whole pesewas, then format it for the page.
final class Money
{
    public static function format(int $minor): string
    {
        return 'GHS ' . number_format(intdiv($minor, 100), 0, '.', ',') . '.' . str_pad((string)($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function parse(string $value): ?int
    {
        if (!preg_match('/^([0-9]{1,8})(?:\.([0-9]{1,2}))?$/D', $value, $parts)) return null;
        return (int)$parts[1] * 100 + (int)str_pad($parts[2] ?? '', 2, '0');
    }
}
