<?php

namespace Amal\TodayArt\Elements;

use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Edge\Element;

/**
 * A drawn element: its attributes go to the native renderer as they are.
 * Colours are "#light|#dark" pairs.
 */
abstract class Drawing extends Element
{
    /** Attribute => type ("string", "float" or "bool") it has on the native side. */
    protected const ATTRIBUTES = [];

    /** @var array<string, string|float|bool> */
    protected array $drawingProps = [];

    public static function make(): static
    {
        return new static;
    }

    public function applyAttributes(array $attrs): void
    {
        foreach (static::ATTRIBUTES as $name => $type) {
            if (! isset($attrs[$name])) {
                continue;
            }

            $this->drawingProps[$name] = match ($type) {
                'float' => (float) $attrs[$name],
                'bool' => filter_var($attrs[$name], FILTER_VALIDATE_BOOLEAN),
                default => (string) $attrs[$name],
            };
        }

        $this->applyA11yAttributes($attrs);
    }

    protected function resolveProps(CallbackRegistry $registry): array
    {
        return $this->drawingProps;
    }
}
