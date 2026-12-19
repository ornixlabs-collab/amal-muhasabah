<?php

namespace Amal\TabBar;

use Illuminate\Support\ServiceProvider;

/**
 * The bar is drawn entirely on the native side; the app selects it with
 * TabBar::presentation('amal:classic'|'amal:pill', …).
 */
class TabBarServiceProvider extends ServiceProvider
{
    public function register(): void {}
}
