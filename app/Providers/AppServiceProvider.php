<?php

namespace App\Providers;

use App\Support\AppLocale;
use App\Support\AppTimezone;
use App\Support\DarkTheme;
use App\Support\Preferences;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Native\Mobile\Facades\Device;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureTimezone();
        AppLocale::apply();
        Preferences::apply();
        DarkTheme::apply();
    }

    /**
     * Run the app in the phone's own timezone so "today" flips at the user's
     * midnight, not UTC's. Off the device this resolves to Asia/Dhaka.
     * Screens that show dates call AppTimezone::refresh() again, because the
     * runtime is persistent and boot() runs only once per process.
     */
    protected function configureTimezone(): void
    {
        AppTimezone::refresh(fn (): ?string => Device::getTimezone());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
