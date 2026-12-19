<?php

use App\Support\Preferences;
use Illuminate\Support\Facades\File;
use Native\Mobile\Testing\Native;

const ACTIVITY = 'app/src/main/java/com/nativephp/mobile/ui/MainActivity.kt';

beforeEach(function () {
    $this->build = sys_get_temp_dir().'/amal-splash-'.uniqid();
    File::ensureDirectoryExists(dirname($this->build.'/'.ACTIVITY));
});

afterEach(fn () => File::deleteDirectory($this->build));

it('replaces the standard loading screen of the installed NativePHP, once', function () {
    File::copy(base_path('vendor/nativephp/mobile/resources/androidstudio/'.ACTIVITY), $this->build.'/'.ACTIVITY);
    $install = fn () => $this->artisan('nativephp:amal-splash:install', ['--platform' => 'android', '--build-path' => $this->build])->assertSuccessful()->run();

    $install();
    $once = File::get($this->build.'/'.ACTIVITY);
    $install();

    expect($once)->toContain('com.amal.plugins.splash.AmalSplash(visible = showSplash)')
        ->not->toContain('visible = showSplash,')
        ->and(File::get($this->build.'/'.ACTIVITY))->toBe($once);
});

it('keeps the standard loading screen when NativePHP has changed the code', function () {
    File::put($this->build.'/'.ACTIVITY, 'class MainActivity');

    $this->artisan('nativephp:amal-splash:install', ['--platform' => 'android', '--build-path' => $this->build])
        ->expectsOutputToContain('the standard loading screen is used')
        ->assertSuccessful();

    expect(File::get($this->build.'/'.ACTIVITY))->toBe('class MainActivity');
});

it('tells the loading screen to keep still when motion is reduced', function () {
    $bridge = Native::fakeBridge()->respondTo('Splash.KeepStill', ['still' => true]);

    Native::visit('/settings')->wait(0.2)->call('setReduceMotion', true);

    $bridge->assertCalled('Splash.KeepStill', fn (array $params): bool => $params['still'] === true);
});

it('passes the saved motion choice on at every launch', function () {
    Preferences::setFlag('reduce_motion', true);
    $bridge = Native::fakeBridge()->respondTo('Splash.KeepStill', ['still' => true]);

    Native::visit('/')->wait(0.2);

    $bridge->assertCalled('Splash.KeepStill', fn (array $params): bool => $params['still'] === true);
});
