<?php

namespace Amal\SoftHaptics;

use Illuminate\Support\ServiceProvider;

class SoftHapticsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SoftHaptics::class, fn (): SoftHaptics => new SoftHaptics);
    }
}
