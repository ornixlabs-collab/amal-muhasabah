<?php

namespace Amal\TodayArt\Elements;

use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Edge\Element;

/**
 * Swipes between days: the page follows the finger, an indicator with the
 * day it leads to slides in from the edge, and the new day slides in from
 * its side. `on-swipe` gets "right" (the day before) or "left" (the day after).
 */
class DaySwipe extends Element
{
    protected string $type = 'amal_day_swipe';

    /** @var array<string, string|bool> */
    protected array $swipeProps = [];

    protected ?string $swipeCallback = null;

    public static function make(): static
    {
        return new static;
    }

    public function applyAttributes(array $attrs): void
    {
        foreach (['day', 'prev', 'next'] as $name) {
            if (isset($attrs[$name])) {
                $this->swipeProps[$name] = (string) $attrs[$name];
            }
        }

        foreach (['older', 'newer', 'moving'] as $name) {
            if (isset($attrs[$name])) {
                $this->swipeProps[$name] = filter_var($attrs[$name], FILTER_VALIDATE_BOOLEAN);
            }
        }

        $callback = $attrs['on_swipe'] ?? $attrs['onSwipe'] ?? $attrs['on-swipe'] ?? null;

        if ($callback !== null) {
            $this->swipeCallback = (string) $callback;
        }

        $this->applyA11yAttributes($attrs);
    }

    protected function resolveProps(CallbackRegistry $registry): array
    {
        $props = $this->swipeProps;

        if ($this->swipeCallback !== null) {
            $props['on_swipe'] = $registry->register($this->swipeCallback);
        }

        return $props;
    }
}
