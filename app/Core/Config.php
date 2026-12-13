<?php
declare(strict_types=1);
namespace App\Core;

/** I used AI explanations and suggestions to help with this part: foundation, 10 Dec 2026. See docs/DEVELOPMENT_LOG.md. */
final class Config
{
    private static array $values = [];

    public static function load(string $path): void
    {
        if (!is_file($path)) return;
        foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            if (!preg_match('/^([A-Z][A-Z0-9_]*)=(.*)$/D', $line, $match)) {
                throw new \RuntimeException('Invalid environment configuration.');
            }
            // Literal values only: no shell execution or variable interpolation.
            $value = trim($match[2]);
            if (strlen($value) >= 2 && in_array($value[0], ['"', "'"], true) && $value[0] === substr($value, -1)) {
                $value = substr($value, 1, -1);
            }
            self::$values[$match[1]] = $value;
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        $external = getenv($key);
        return $external !== false ? $external : (self::$values[$key] ?? $default);
    }
}
