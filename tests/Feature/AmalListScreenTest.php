<?php

use App\Enums\AmalCategory;
use App\Enums\AmalKind;
use App\Enums\AmalSchedule;
use App\Models\AmalItem;
use App\NativeComponents\AmalList;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    AmalItem::query()->delete();
    $this->fajr = AmalItem::factory()->create(['name' => 'ফজর', 'category' => AmalCategory::FardSalah, 'sort_order' => 0]);
    $this->dhuhr = AmalItem::factory()->create(['name' => 'যোহর', 'category' => AmalCategory::FardSalah, 'sort_order' => 1]);
});

it('lists every amal under its category with a back button and no tab bar', function () {
    Native::visit('/amal')
        ->assertScreen(AmalList::class)
        ->assertNavTitle('আমলের তালিকা')
        ->assertTabBarHidden()
        ->assertSee('ফরজ নামাজ')
        ->assertSee('ফজর')
        ->assertSee('যোহর');
});

it('opens the bottom sheet filled with the tapped amal', function () {
    Native::visit('/amal')
        ->tap("amal-edit-{$this->dhuhr->id}")
        ->assertSet('sheetOpen', true)
        ->assertSet('editingId', $this->dhuhr->id)
        ->assertSet('name', 'যোহর')
        ->assertSet('category', AmalCategory::FardSalah->value);
});

it('renames an amal and closes the sheet on save', function () {
    Native::visit('/amal')
        ->tap("amal-edit-{$this->fajr->id}")
        ->set('name', 'ফজর (জামাতে)')
        ->tap('amal-save')
        ->assertSet('sheetOpen', false)
        ->assertSee('ফজর (জামাতে)');

    expect($this->fajr->fresh()->name)->toBe('ফজর (জামাতে)');
});

it('adds a new counter amal on chosen weekdays', function () {
    Native::visit('/amal')
        ->tap('amal-add')
        ->set('name', 'সূরা কাহফ')
        ->call('setCategory', 'কুরআন')
        ->call('setKind', 'গণনা (তাসবীহ)')
        ->set('targetCount', '10')
        ->set('unit', 'আয়াত')
        ->call('setSchedule', 'নির্দিষ্ট দিনে')
        ->tap('weekday-5')
        ->tap('amal-save')
        ->assertSet('sheetOpen', false);

    expect(AmalItem::where('name', 'সূরা কাহফ')->sole())
        ->category->toBe(AmalCategory::Quran)
        ->kind->toBe(AmalKind::Counter)
        ->target_count->toBe(10)
        ->schedule->toBe(AmalSchedule::Days)
        ->schedule_days->toBe([5]);
});

it('keeps the sheet open and shows the error when the name is empty', function () {
    Native::visit('/amal')
        ->tap('amal-add')
        ->set('name', '')
        ->tap('amal-save')
        ->assertSet('sheetOpen', true)
        ->assertSee('আমলের নাম লিখুন');

    expect(AmalItem::count())->toBe(2);
});

it('shows the weekday error when specific days has none picked', function () {
    Native::visit('/amal')
        ->tap('amal-add')
        ->set('name', 'রোজা')
        ->call('setSchedule', 'নির্দিষ্ট দিনে')
        ->tap('amal-save')
        ->assertSee('অন্তত একটি দিন বেছে নিন');
});

it('reorders with the up and down buttons', function () {
    Native::visit('/amal')->tap("amal-up-{$this->dhuhr->id}");

    expect($this->dhuhr->fresh()->sort_order)->toBe(0)
        ->and($this->fajr->fresh()->sort_order)->toBe(1);
});

it('asks before deleting, then deletes', function () {
    Native::visit('/amal')
        ->tap("amal-edit-{$this->fajr->id}")
        ->tap('amal-delete')
        ->assertSet('confirmingDelete', true)
        ->assertSee('আমলটি মুছবেন?')
        ->tap('amal-delete-confirm')
        ->assertSet('sheetOpen', false);

    expect(AmalItem::find($this->fajr->id))->toBeNull();
});

it('pauses an amal so today no longer lists it', function () {
    expect(json_encode(Native::visit('/')->tree(), JSON_UNESCAPED_UNICODE))->toContain("amal-row-{$this->fajr->id}\"");

    Native::visit('/amal')
        ->tap("amal-edit-{$this->fajr->id}")
        ->set('isActive', false)
        ->tap('amal-save');

    expect($this->fajr->fresh()->is_active)->toBeFalse();

    // "ফজর" still shows in the prayer-time card, so look for the amal row itself.
    $today = json_encode(Native::visit('/')->tree(), JSON_UNESCAPED_UNICODE);
    expect($today)->not->toContain("amal-row-{$this->fajr->id}\"");
});

it('keeps the editor accessible with the sheet open', function () {
    Native::visit('/amal')
        ->tap("amal-edit-{$this->fajr->id}")
        ->assertAccessible();
});
