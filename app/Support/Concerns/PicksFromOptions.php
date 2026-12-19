<?php

namespace App\Support\Concerns;

use BackedEnum;

/**
 * A select reports the chosen label; these map labels back to enum values.
 */
trait PicksFromOptions
{
    /**
     * @param  list<BackedEnum>  $cases  each with a label() method
     */
    protected function valueForLabel(array $cases, string $label): ?string
    {
        foreach ($cases as $case) {
            if ($case->label() === $label) {
                return (string) $case->value;
            }
        }

        return null;
    }

    /**
     * @param  list<BackedEnum>  $cases
     * @return list<string> labels with "none" first
     */
    protected function optionalLabels(array $cases): array
    {
        return [__('app.none'), ...array_map(fn (BackedEnum $case): string => $case->label(), $cases)];
    }
}
