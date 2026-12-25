<?php

namespace App\NativeComponents;

use App\Services\AdhkarProgress;
use App\Support\Adhkar as AdhkarText;
use App\Support\Haptic;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * One set of adhkar, a dhikr a page: swipe sideways to move, tap the
 * counter to count. Finishing the set goes back to its list.
 */
class AdhkarReader extends NativeComponent
{
    public string $set = 'morning';

    /** The dhikr's position, from the route. */
    public string $dhikr = '0';

    /** True right after a dhikr reached its count: the pager lets its tick play before gliding on. */
    public bool $settling = false;

    public function mount(): void
    {
        if (! AdhkarText::isSet($this->set)) {
            $this->set = AdhkarText::MORNING;
        }

        $this->dhikr = (string) min(max(0, (int) $this->dhikr), count(AdhkarText::for($this->set)) - 1);
    }

    public function navTitle(): string
    {
        return __('adhkar.sets.'.$this->set);
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    /** The pager settled on another page. */
    public function turnTo(int $position): void
    {
        $this->settling = false;

        if (isset(AdhkarText::for($this->set)[$position])) {
            $this->dhikr = (string) $position;
        }
    }

    public function count(): void
    {
        $this->settling = false;
        $position = (int) $this->dhikr;
        $next = app(AdhkarProgress::class)->tap($this->set, $position, $this->today());

        if ($next === null) {
            Haptic::celebrate();
            $this->back();

            return;
        }

        if ($next === $position) {
            Haptic::select();

            return;
        }

        Haptic::success();
        $this->settling = true;
        $this->dhikr = (string) $next;
    }

    public function resetOne(): void
    {
        $this->settling = false;
        app(AdhkarProgress::class)->resetOne($this->set, (int) $this->dhikr, $this->today());
    }

    public function render(): View
    {
        $summary = app(AdhkarProgress::class)->summary($this->set, $this->today());

        return view('native.adhkar-reader', [
            'set' => $this->set,
            'position' => (int) $this->dhikr,
            'settling' => $this->settling,
            ...$summary,
        ]);
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::instance(Date::today());
    }
}
