<?php

namespace Amal\Splash;

use Amal\Splash\Commands\InstallSplashCommand;
use Illuminate\Support\ServiceProvider;

class SplashServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Splash::class, fn (): Splash => new Splash);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([InstallSplashCommand::class]);
        }
    }
}
