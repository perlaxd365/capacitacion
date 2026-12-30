<?php

namespace App\Support;

final class Env
{
    public static function string(string $key, string $default = ''): string
    {
        $value = $_ENV[$key] ?? getenv($key);

        if ($value === false || $value === null) {
            return $default;
        }

        return trim((string) $value);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = strtolower(self::string($key, $default ? 'true' : 'false'));

        return in_array($value, ['1', 'true', 'yes', 'on', 'si', 'sí'], true);
    }

    public static function int(string $key, int $default): int
    {
        $value = self::string($key);

        return $value === '' ? $default : (int) $value;
    }

    /** @return array<int, string> */
    public static function csv(string $key): array
    {
        $raw = self::string($key);

        if ($raw === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}
