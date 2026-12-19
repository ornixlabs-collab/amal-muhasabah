<?php

namespace App\Providers;

use Amal\SoftHaptics\SoftHapticsServiceProvider;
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
            \Amal\TabBar\TabBarServiceProvider::class,
            \Amal\Reminders\RemindersServiceProvider::class,
            \Amal\Device\DeviceServiceProvider::class,
        
        
        

        ];
    }
}
