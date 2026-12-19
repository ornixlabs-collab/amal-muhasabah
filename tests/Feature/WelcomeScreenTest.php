<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Setting;
use App\Support\Onboarding;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    Setting::query()->where('key', 'onboarded')->delete();
    $this->travelTo(CarbonImmutable::parse('2026-12-18 12:00', 'Asia/Dhaka'));
});

it('sends a fresh install to the welcome screen', function () {
    Native::visit('/')->assertReplacedWith('/welcome');
});

it('never shows the welcome to someone already logging amal', function () {
    DailyLog::query()->create(['amal_item_id' => AmalItem::query()->value('id'), 'date' => '2026-12-17', 'done' => true]);

    expect(Onboarding::isDue())->toBeFalse();
});

it('walks through every step and lands on today', function () {
    $screen = Native::visit('/welcome')
        ->assertSee('প্রতিদিনের আমলের হিসাব, নিজের সাথে')
        ->assertSee('"সকল আমল নিয়তের উপর নির্ভরশীল।"');

    $screen->tap('welcome-next')->assertSee('আপনাকে কী নামে ডাকব?')->assertSee('ধাপ ২ / ৫');
    $screen->set('name', '  আব্দুল্লাহ   ইবনে  ')->tap('welcome-next')->assertSee('নামাজের সময়ের জন্য অবস্থান');
    expect(Onboarding::name())->toBe('আব্দুল্লাহ ইবনে');

    $screen->call('setDistrict', 'খুলনা');
    expect(Setting::get('prayer_location')['district'])->toBe('khulna');

    $screen->tap('welcome-next')->assertSee('কোন আমলগুলোর হিসাব রাখবেন?');
    $tahajjud = AmalItem::query()->where('key', 'tahajjud')->first();
    $screen->call('setTracked', $tahajjud->id, false);
    expect($tahajjud->fresh()->is_active)->toBeFalse();

    $screen->tap('welcome-next')->assertSee('নামাজ ও আমলের রিমাইন্ডার');
    $screen->tap('welcome-finish')->assertReplacedWith('/');

    expect(Onboarding::isDue())->toBeFalse();
});

it('goes back a step', function () {
    Native::visit('/welcome')->tap('welcome-next')->tap('welcome-back')->assertSee('প্রতিদিনের আমলের হিসাব, নিজের সাথে');
});

it('greets the user by name on today', function () {
    Onboarding::complete();
    Onboarding::setName('মারইয়াম');

    Native::visit('/')->wait(0.2)->assertSee('আসসালামু আলাইকুম, মারইয়াম');
});

it('keeps the welcome screen accessible', function () {
    Native::visit('/welcome')->assertAccessible();
});

it('offers the tour from the first welcome screen', function () {
    Native::visit('/welcome')
        ->assertSee('অ্যাপটি ঘুরে দেখুন · ১ মিনিট')
        ->tap('welcome-tour')
        ->assertReplacedWith('/');
});
