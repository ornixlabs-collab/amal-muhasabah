<?php

namespace App\NativeComponents;

use Illuminate\View\View;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * Who made the parts the app is built on: audio, icons, prayer times,
 * Hijri dates and fonts, and the maker.
 */
class Credits extends NativeComponent
{
    public function navTitle(): string
    {
        return __('settings.about.credits');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function render(): View
    {
        return view('native.credits', [
            'lines' => [
                ['ref' => 'about-sound-credit', 'text' => __('settings.about.credit_sound', ['credit' => (string) config('amal.celebration.sound_credit')])],
                ['ref' => 'credit-adhan', 'text' => __('settings.about.credit_adhan')],
                ['ref' => 'credit-icons', 'text' => __('settings.about.credit_icons')],
                ['ref' => 'credit-prayer', 'text' => __('settings.about.credit_prayer')],
                ['ref' => 'credit-hijri', 'text' => __('settings.about.credit_hijri')],
                ['ref' => 'credit-fonts', 'text' => __('settings.about.credit_fonts')],
            ],
        ]);
    }
}
