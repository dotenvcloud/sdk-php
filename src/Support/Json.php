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

    /**
     * A JSON:API resource object flattened to its attributes plus its id.
     *
     * @return array<string, mixed>
     */
    public static function resource(mixed $value): array
    {
        $object = self::object($value);
        $attributes = self::object($object['attributes'] ?? null);

        return array_key_exists('id', $object) ? ['id' => $object['id']] + $attributes : $attributes;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function resources(mixed $value): array
    {
        return array_map(self::resource(...), self::objects($value));
    }

    public static function string(mixed $value, string $default): string
    {
        return is_string($value) ? $value : $default;
    }
}
