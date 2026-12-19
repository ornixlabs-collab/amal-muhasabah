<?php

namespace App\Providers;

use Amal\Device\DeviceServiceProvider;
use Amal\Reminders\RemindersServiceProvider;
use Amal\SoftHaptics\SoftHapticsServiceProvider;
use Amal\Splash\SplashServiceProvider;
use Amal\TabBar\TabBarServiceProvider;
use Amal\TodayArt\TodayArtServiceProvider;
use CodyPChristian\NativeLottie\NativeLottieServiceProvider;
use Illuminate\Support\ServiceProvider;
use Native\Mobile\UI\NativeUIServiceProvider;
use NativePHP\MediaPlayer\MediaPlayerServiceProvider;

class NativeServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }

    /**
     * The NativePHP plugins to enable.
     *
     * Only plugins listed here will be compiled into your native builds.
     * This is a security measure to prevent transitive dependencies from
     * automatically registering plugins without your explicit consent.
     *
     * @return array<int, class-string<ServiceProvider>>
     */
    public function plugins(): array
    {
        return [
            NativeUIServiceProvider::class,
            NativeLottieServiceProvider::class,
            MediaPlayerServiceProvider::class,
            SoftHapticsServiceProvider::class,
            TabBarServiceProvider::class,
            RemindersServiceProvider::class,
            DeviceServiceProvider::class,
            SplashServiceProvider::class,
            TodayArtServiceProvider::class,
        ];
    }
}
