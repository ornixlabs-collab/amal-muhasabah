<?php

namespace Amal\TodayArt\Elements;

use Native\Mobile\Edge\CallbackRegistry;
use Native\Mobile\Edge\Element;

/**
 * Horizontal pager whose programmatic moves wait `delay` ms and then glide.
 * Children are the pages; `on-page-change` gets the settled page index.
 */
class GlidePager extends Element
{
    protected string $type = 'amal_glide_pager';

    /** @var array<string, int|bool> */
    protected array $pagerProps = [];

    protected ?string $pageCallback = null;

    public static function make(): static
    {
        return new static;
    }

    public function applyAttributes(array $attrs): void
    {
        if (isset($attrs['page'])) {
            $this->pagerProps['page'] = max(0, (int) $attrs['page']);
        }

        if (isset($attrs['delay'])) {
            $this->pagerProps['delay'] = max(0, (int) $attrs['delay']);
        }

        if (isset($attrs['moving'])) {
            $this->pagerProps['moving'] = filter_var($attrs['moving'], FILTER_VALIDATE_BOOLEAN);
        }

        $callback = $attrs['on_page_change'] ?? $attrs['onPageChange'] ?? $attrs['on-page-change'] ?? null;

        if ($callback !== null) {
            $this->pageCallback = (string) $callback;
        }

        $this->applyA11yAttributes($attrs);
    }

    protected function resolveProps(CallbackRegistry $registry): array
    {
        $props = $this->pagerProps;

        if ($this->pageCallback !== null) {
            $props['on_page_change'] = $registry->register($this->pageCallback);
        }

        return $props;
    }
}
