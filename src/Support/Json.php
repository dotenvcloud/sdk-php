<?php

declare(strict_types=1);

namespace DotEnv\SDK\Support;

final class Json
{
    /**
     * @return array<string, mixed>
     */
    public static function object(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $object = [];
        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $object[$key] = $item;
            }
        }

        return $object;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function objects(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_map(
            self::object(...),
            array_filter($value, is_array(...)),
        ));
    }

    public static function string(mixed $value, string $default): string
    {
        return is_string($value) ? $value : $default;
    }
}
