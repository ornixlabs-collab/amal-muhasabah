<?php

namespace App\Support;

final class Text
{
    /** Trimmed text, or null when nothing is left. */
    public static function orNull(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
