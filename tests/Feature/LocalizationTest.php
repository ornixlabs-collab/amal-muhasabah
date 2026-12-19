<?php

use App\Models\AmalItem;
use App\Models\Setting;
use App\NativeComponents\Settings;
use App\Support\AppLocale;
use App\Support\BanglaNumber;
use App\Support\DateText;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-19 10:00', 'Asia/Dhaka'));
});

afterEach(function () {
    app()->setLocale('bn');
});

it('starts in bengali', function () {
    expect(app()->getLocale())->toBe('bn')
        ->and(AppLocale::current())->toBe('bn');
});

it('writes numbers in western digits in english and bengali digits in bengali', function () {
    expect(BanglaNumber::fraction(3, 5))->toBe('৩/৫');

    app()->setLocale('en');

    expect(BanglaNumber::fraction(3, 5))->toBe('3/5')
        ->and(BanglaNumber::percent(0.5))->toBe('50%')
        ->and(BanglaNumber::toWestern('১০'))->toBe('10');
});

it('writes a day and a month in the app language', function () {
    $date = CarbonImmutable::parse('2026-12-19');

    expect(DateText::day($date))->toBe('১৯ ডিসেম্বর ২০২৬')
        ->and(DateText::month($date))->toBe('ডিসেম্বর ২০২৬');

    app()->setLocale('en');

    expect(DateText::day($date))->toBe('19 December 2026')
        ->and(DateText::month($date))->toBe('December 2026');
});

it('shows the seeded amal in the chosen language', function () {
    $fajr = AmalItem::where('key', 'fajr')->sole();
    $istighfar = AmalItem::where('key', 'istighfar')->sole();

    expect($fajr->name)->toBe('ফজর')
        ->and($fajr->tag)->toBe('জামাতে')
        ->and($istighfar->unit)->toBe('বার');

    app()->setLocale('en');

    expect($fajr->name)->toBe('Fajr')
        ->and($fajr->tag)->toBe('In congregation')
        ->and($istighfar->unit)->toBe('times');
});

it('keeps a name the user typed in every language', function () {
    $fajr = AmalItem::where('key', 'fajr')->sole();
    $fajr->update(['name' => 'ফজর — মসজিদে']);

    app()->setLocale('en');

    expect($fajr->fresh()->name)->toBe('ফজর — মসজিদে');
});

it('keeps a seeded amal translatable when saved from the editor unchanged', function () {
    $fajr = AmalItem::where('key', 'fajr')->sole();

    Native::visit('/amal')
        ->tap("amal-edit-{$fajr->id}")
        ->tap('amal-save');

    expect($fajr->fresh()->getRawOriginal('name'))->toBeNull();
});

it('turns untouched bengali defaults of an existing install into translatable rows', function () {
    $fajr = AmalItem::where('key', 'fajr')->sole();
    $witr = AmalItem::where('key', 'witr')->sole();
    // An install from before languages stored the Bengali text itself.
    AmalItem::whereKey($fajr->id)->update(['name' => 'ফজর', 'tag' => 'জামাতে']);
    AmalItem::whereKey($witr->id)->update(['name' => 'বিতর (৩ রাকাত)']);

    $migration = require database_path('migrations/2026_12_18_181453_make_default_amal_text_translatable.php');
    $migration->up();

    expect($fajr->fresh()->getRawOriginal('name'))->toBeNull()
        ->and($fajr->fresh()->getRawOriginal('tag'))->toBeNull()
        ->and($witr->fresh()->getRawOriginal('name'))->toBe('বিতর (৩ রাকাত)');
});

it('switches the whole app to english from settings and remembers it', function () {
    Native::visit('/settings')
        ->assertScreen(Settings::class)
        ->tap('language-en')
        ->assertSee('Settings');

    expect(app()->getLocale())->toBe('en')
        ->and(Setting::get('locale'))->toBe('en');

    Native::visit('/')
        ->assertSee('Fajr')
        ->assertSee('0/24')
        ->assertSee('10 Rajab 1448')
        ->assertSee('AH · Night 10 of the moon');
});

it('applies the saved language when the app starts', function () {
    Setting::put('locale', 'en');
    app()->setLocale('bn');

    AppLocale::apply();

    expect(app()->getLocale())->toBe('en');
});

it('ignores an unknown saved language', function () {
    Setting::put('locale', 'fr');

    AppLocale::apply();

    expect(app()->getLocale())->toBe('bn');
});

it('lets the user clear the note of a seeded amal', function () {
    $sunnah = AmalItem::where('key', 'sunnah_muakkadah')->sole();

    Native::visit('/amal')
        ->tap("amal-edit-{$sunnah->id}")
        ->set('note', '')
        ->tap('amal-save');

    expect($sunnah->fresh()->note)->toBe('');

    app()->setLocale('en');

    expect($sunnah->fresh()->note)->toBe('');
});
