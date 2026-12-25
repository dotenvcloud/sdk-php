<?php

declare(strict_types=1);

namespace DotEnv\SDK\Support;

final class Level
{
    /**
     * The request fields naming a level; an empty target or environment is left out.
     *
     * @return array<string, string>
     */
    public static function fields(string $project, ?string $target, ?string $environment): array
    {
        return ['project' => $project] + array_filter([
            'target' => $target,
            'environment' => $environment,
        ], fn (?string $v): bool => $v !== null && $v !== '');
    }
}
