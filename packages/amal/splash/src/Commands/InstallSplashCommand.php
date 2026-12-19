<?php

namespace Amal\Splash\Commands;

use Native\Mobile\Plugins\Commands\NativePluginHookCommand;

/**
 * Puts AmalSplash in place of the standard loading picture in the generated
 * MainActivity. Runs before every build; a second run changes nothing.
 */
class InstallSplashCommand extends NativePluginHookCommand
{
    private const ACTIVITY = 'app/src/main/java/com/nativephp/mobile/ui/MainActivity.kt';

    private const STANDARD = '/AnimatedVisibility\(\s*visible = showSplash,\s*exit = fadeOut\([^{]*\)\s*\{\s*SplashScreen\(\)\s*\}/';

    private const OURS = 'com.amal.plugins.splash.AmalSplash(visible = showSplash)';

    protected $signature = 'nativephp:amal-splash:install';

    protected $description = 'Use the Amal Muhasabah loading screen in the Android build';

    protected $hidden = true;

    public function handle(): int
    {
        if (! $this->isAndroid()) {
            return self::SUCCESS;
        }

        $path = $this->buildPath().'/'.self::ACTIVITY;
        $source = is_file($path) ? (string) file_get_contents($path) : '';

        if (str_contains($source, self::OURS)) {
            return self::SUCCESS;
        }

        $patched = preg_replace(self::STANDARD, self::OURS, $source, 1, $count);

        if ($patched === null || $count !== 1) {
            // NativePHP changed this code: a plain loading screen beats a failed build.
            $this->warn('amal/splash: MainActivity.kt has changed, so the standard loading screen is used.');

            return self::SUCCESS;
        }

        if (file_put_contents($path, $patched) === false) {
            $this->error("amal/splash: could not write {$path}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
