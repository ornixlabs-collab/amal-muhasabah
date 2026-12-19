<?php

namespace App\NativeComponents;

use App\Models\WeeklyMuhasabah;
use App\Services\MuhasabahService;
use App\Support\Concerns\LoadsWithSkeleton;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * Every saved weekly muhasabah, newest first.
 */
#[Lazy]
class MuhasabahHistory extends NativeComponent
{
    use LoadsWithSkeleton;

    public function navTitle(): string
    {
        return __('week.muhasabah.history_title');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function open(int $entryId): void
    {
        $entry = WeeklyMuhasabah::find($entryId);

        if ($entry !== null) {
            $this->navigate("/week/{$entry->week_start->toDateString()}/muhasabah");
        }
    }

    protected function skeleton(): string
    {
        return 'list';
    }

    public function render(): View
    {
        return view('native.muhasabah-history', [
            ...$this->entrance(),
            'entries' => app(MuhasabahService::class)->history(),
        ]);
    }
}
