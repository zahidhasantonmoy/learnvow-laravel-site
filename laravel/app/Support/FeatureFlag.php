<?php

namespace App\Support;

class FeatureFlag
{
    public static function enabled(string $flag): bool
    {
        return (bool) config("learnvow.features.{$flag}", false);
    }

    /**
     * @return array<string, bool>
     */
    public static function all(): array
    {
        $flags = (array) config('learnvow.features', []);

        return array_map(static fn (mixed $v): bool => (bool) $v, $flags);
    }
}
