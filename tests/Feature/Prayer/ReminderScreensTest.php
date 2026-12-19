<?php

use Amal\Device\Events\LocationFound;
use Amal\Reminders\Reminders;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Reminder;
use App\Models\Setting;
use App\Services\ReminderInbox;
use App\Services\ReminderScheduler;
use App\Support\Prayer\PrayerLocation;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

/**
 * Stands in for the amal/reminders plugin: records what PHP asks of it.
 */
class FakeReminders extends Reminders
{
    /** @var list<array{0: string, 1: array<string, mixed>}> */
    public array $calls = [];

    /** @var array<string, mixed> */
    public array $status = ['notifications' => true, 'exact' => true, 'battery' => true, 'full_screen' => true];

    public bool $adhanPlays = true;

    /** @var list<array{amal_item_id: int, date: string}> */
    public array $inbox = [];

    protected function call(string $method, array $params): array
    {
        $this->calls[] = [$method, $params];

        return match ($method) {
            'Reminders.Status' => $this->status,
            'Reminders.Drain' => ['done' => array_splice($this->inbox, 0)],
            'Reminders.Sync' => ['synced' => true],
            'Reminders.PlayAdhan' => ['playing' => $this->adhanPlays],
            default => [],
        };
    }

    /** @return list<array<string, mixed>> items of the last sync */
    public function lastSync(): array
    {
        $syncs = array_values(array_filter($this->calls, fn (array $call): bool => $call[0] === 'Reminders.Sync'));

        return $syncs === [] ? [] : end($syncs)[1]['items'];
    }

    public function syncCount(): int
    {
        return count(array_filter($this->calls, fn (array $call): bool => $call[0] === 'Reminders.Sync'));
    }
}

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 12:00', 'Asia/Dhaka'));
    $this->reminders = new FakeReminders;
    app()->instance(Reminders::class, $this->reminders);
    Amal\Reminders\Facades\Reminders::clearResolvedInstances();
});

it('hands the planned week to the phone with Bengali button labels', function () {
    app(ReminderScheduler::class)->sync();

    $sync = collect($this->reminders->calls)->firstWhere(0, 'Reminders.Sync')[1];

    expect($sync['labels'])->toMatchArray(['done' => 'সম্পন্ন', 'dismiss' => 'বন্ধ করুন'])
        ->and($sync['labels']['channels']['alarm'])->toBe('তাহাজ্জুদ অ্যালার্ম')
        ->and(collect($sync['items'])->pluck('id'))->toContain('prayer.asr@2026-12-18');
});

it('syncs reminders when the app opens on today', function () {
    Native::visit('/');

    expect($this->reminders->syncCount())->toBeGreaterThan(0);
});

it('ticks an amal marked done on a notification', function () {
    $fajr = AmalItem::query()->where('key', 'fajr')->first();
    $this->reminders->inbox = [['amal_item_id' => $fajr->id, 'date' => '2026-12-18']];

    expect(app(ReminderInbox::class)->collect())->toBe([$fajr->name])
        ->and(DailyLog::query()->where('amal_item_id', $fajr->id)->value('done'))->toBeTrue();

    // A second press never unticks it.
    $this->reminders->inbox = [['amal_item_id' => $fajr->id, 'date' => '2026-12-18']];
    app(ReminderInbox::class)->collect();
    expect(DailyLog::query()->where('amal_item_id', $fajr->id)->value('done'))->toBeTrue();
});

it('ignores a done press for a future day or an unknown amal', function () {
    $this->reminders->inbox = [['amal_item_id' => 999, 'date' => '2026-12-18'], ['amal_item_id' => AmalItem::query()->value('id'), 'date' => '2026-12-25']];

    expect(app(ReminderInbox::class)->collect())->toBe([]);
});

it('shows the Hijri date, next prayer and countdown on today', function () {
    $screen = Native::visit('/')->wait(0.2);

    $screen->assertSee('৯ রজব ১৪৪৮ হিজরি')
        ->assertSee('আসর · ৩:৩৯')
        ->assertSee('৩ ঘণ্টা ৩৯ মিনিট বাকি');
});

it('opens prayer settings from the prayer card', function () {
    Native::visit('/')->wait(0.2)->tap('prayer-card')->assertNavigatedTo('/prayer');
});

it('changes district, method and school, and re-plans the reminders', function () {
    $screen = Native::visit('/prayer')->wait(0.2);
    $before = $this->reminders->syncCount();

    $screen->call('setDistrict', 'সিলেট');
    expect(Setting::get('prayer_location')['district'])->toBe('sylhet');

    $screen->call('setMethod', 'মুসলিম ওয়ার্ল্ড লীগ');
    expect(Setting::get('prayer_method'))->toBe('MWL');

    $screen->tap('prayer-school-standard');
    expect(Setting::get('prayer_school'))->toBe('STANDARD')
        ->and($this->reminders->syncCount())->toBe($before + 3);
});

const MIRPUR = [
    'bn' => ['name' => 'মিরপুর, ঢাকা', 'address' => 'রোড ১০, মিরপুর, ঢাকা ১২১৬'],
    'en' => ['name' => 'Mirpur, Dhaka', 'address' => 'Road 10, Mirpur, Dhaka 1216'],
];

it('saves the place GPS found only after the user confirms it', function () {
    $screen = Native::visit('/prayer')->wait(0.2);
    $before = $this->reminders->syncCount();

    $screen->emitNative(LocationFound::class, ['latitude' => 23.80691, 'longitude' => 90.36873, 'accuracy' => 18.4, 'places' => MIRPUR])
        ->assertSet('confirmingLocation', true)
        ->assertSee('মিরপুর, ঢাকা')
        ->assertSee('রোড ১০, মিরপুর, ঢাকা ১২১৬')
        ->assertSee('২৩.৮০৬৯১, ৯০.৩৬৮৭৩ · প্রায় ১৮ মিটার পর্যন্ত সঠিক');
    expect(Setting::get('prayer_location'))->toBeNull()
        ->and($this->reminders->syncCount())->toBe($before);

    $screen->tap('location-confirm-yes')
        ->assertSet('confirmingLocation', false)
        ->assertSee('জিপিএস অবস্থান সংরক্ষিত হয়েছে')
        ->call('rejectLocation') // the sheet reports its own closing
        ->assertSee('জিপিএস অবস্থান সংরক্ষিত হয়েছে');
    expect(Setting::get('prayer_location'))->toMatchArray(['source' => 'gps', 'lat' => 23.8069, 'lng' => 90.3687])
        ->and(PrayerLocation::label())->toBe('মিরপুর, ঢাকা')
        ->and($this->reminders->syncCount())->toBe($before + 1);

    app()->setLocale('en');
    expect(PrayerLocation::label())->toBe('Mirpur, Dhaka');
});

it('keeps the location in use when the found one is refused', function () {
    PrayerLocation::setDistrict('sylhet');

    Native::visit('/prayer')->wait(0.2)
        ->call('locationFound', 23.8069, 90.3687, 18.4, MIRPUR)
        ->tap('location-reject')
        ->assertSet('confirmingLocation', false)
        ->call('confirmLocation');

    expect(PrayerLocation::label())->toBe('সিলেট');
});

it('offers the nearest district when the place has no name offline', function () {
    Native::visit('/prayer')->wait(0.2)
        ->call('locationFound', 23.8069, 90.3687)
        ->assertSee('ঢাকা (জিপিএস)')
        ->assertAccessible()
        ->tap('location-confirm-yes');

    expect(PrayerLocation::label())->toBe('ঢাকা (জিপিএস)');
});

it('says when location may not be used', function () {
    Native::visit('/prayer')->wait(0.2)
        ->call('locationFailed', 'denied')
        ->assertSee('এই অ্যাপের লোকেশন ব্যবহারের অনুমতি নেই');
});

it('moves the Hijri date by a day, within two days', function () {
    $screen = Native::visit('/prayer')->wait(0.2);

    $screen->tap('hijri-plus')->tap('hijri-plus')->tap('hijri-plus');

    expect(Setting::get('hijri_adjust'))->toBe(2);
    $screen->assertSee('১১ রজব ১৪৪৮ হিজরি');
});

it('turns a reminder off and changes its offset', function () {
    $isha = Reminder::query()->where('key', 'prayer.isha')->first();
    $asr = Reminder::query()->where('key', 'prayer.asr')->first();
    $screen = Native::visit('/reminders')->wait(0.2);

    $screen->call('setEnabled', $isha->id, false);
    $screen->call('setOffset', $asr->id, '১০ মিনিট আগে');

    expect($isha->fresh()->enabled)->toBeFalse()
        ->and($asr->fresh()->offset_minutes)->toBe(10)
        ->and(collect($this->reminders->lastSync())->pluck('id'))->not->toContain('prayer.isha@2026-12-18');
});

it('sets up the Tahajjud alarm at a fixed time', function () {
    $tahajjud = Reminder::query()->where('key', 'tahajjud')->first();
    $screen = Native::visit('/reminders')->wait(0.2);

    $screen->call('setEnabled', $tahajjud->id, true)
        ->tap('tahajjud-mode-fixed');
    $screen->call('setTime', $tahajjud->id, '04:05');
    $screen->call('setTime', $tahajjud->id, '25:99');

    expect($tahajjud->fresh())->mode->toBe('fixed')->time->toBe('04:05');
    $screen->assertSee('পরের অ্যালার্ম');

    $alarm = collect($this->reminders->lastSync())->firstWhere('id', 'tahajjud@2026-12-19');
    expect($alarm['channel'])->toBe('alarm');
});

it('adds and deletes a custom reminder for an amal', function () {
    $tilawah = AmalItem::query()->where('key', 'tilawah')->first();
    $screen = Native::visit('/reminders')->wait(0.2);

    $screen->call('addCustom', $tilawah->name);
    $custom = Reminder::query()->where('amal_item_id', $tilawah->id)->first();

    expect($custom)->not->toBeNull()->time->toBe('07:00');

    $screen->tap("custom-delete-{$custom->id}");
    expect(Reminder::query()->whereKey($custom->id)->exists())->toBeFalse();
});

it('lists what Android still needs to allow, with a button for each', function () {
    $this->reminders->status = ['notifications' => false, 'exact' => false, 'battery' => true, 'full_screen' => true];

    $screen = Native::visit('/reminders')->wait(0.2)
        ->assertSee('নোটিফিকেশনের অনুমতি নেই')
        ->assertSee('সঠিক সময়ে অ্যালার্মের অনুমতি নেই')
        ->assertDontSee('ব্যাটারি সাশ্রয় চালু');

    $screen->tap('permission-allow');
    $screen->tap('permission-open-exact');

    expect(collect($this->reminders->calls)->pluck(0))->toContain('Reminders.RequestPermission')
        ->and(collect($this->reminders->calls)->firstWhere(0, 'Reminders.OpenSettings')[1])->toBe(['target' => 'exact']);
});

it('keeps the reminder and prayer screens accessible', function (string $uri) {
    Native::visit($uri)->wait(0.2)->assertAccessible();
})->with(['/reminders', '/prayer']);

it('calls the adhan at prayer times until it is turned off', function () {
    $screen = Native::visit('/reminders')->wait(0.2);
    $labels = fn (): array => collect($this->reminders->calls)->where(0, 'Reminders.Sync')->last()[1]['labels'];

    $screen->call('setAdhan', true);
    expect($labels()['adhan'])->toBeTrue()
        ->and($labels()['channels']['prayer_adhan'])->toBe('নামাজের সময় (আজান)');

    $screen->call('setAdhan', false);
    expect($labels()['adhan'])->toBeFalse()
        ->and(Setting::get('adhan'))->toBeFalse();
});

it('shows the adhan switch with the prayer reminders', function () {
    Native::visit('/reminders')->wait(0.2)
        ->assertSee('আজান')
        ->assertSee('নামাজের সময় সাধারণ শব্দের বদলে আজান বাজবে। ফোন সাইলেন্টে থাকলে বাজবে না।');
});

it('ships one adhan for every prayer, with a free one to fall back on', function () {
    $plugin = base_path('packages/amal/reminders');
    $assets = json_decode(file_get_contents($plugin.'/nativephp.json'), true)['assets']['android'];

    $sounds = array_filter($assets, fn (string $target): bool => str_starts_with($target, 'res/raw/'));

    expect(array_values($sounds))->toBe(['res/raw/amal_adhan.mp3', 'res/raw/amal_adhan_cc0.ogg'])
        ->and(file_get_contents($plugin.'/resources/sounds/amal_adhan_cc0.ogg', length: 4))->toBe('OggS');
});

it('plays the adhan to listen to, and stops it', function () {
    $screen = Native::visit('/reminders')->wait(0.2);
    $adhanCalls = fn (): array => collect($this->reminders->calls)
        ->filter(fn (array $call): bool => str_ends_with($call[0], 'Adhan'))
        ->map(fn (array $call): array => [$call[0], $call[1]['adhan'] ?? null])->values()->all();

    $screen->tap('adhan-play-prayer')->assertSet('playingAdhan', 'prayer')
        ->assertDontSee('ফজরের আজান')
        ->tap('adhan-play-prayer')->assertSet('playingAdhan', null);

    expect($adhanCalls())->toBe([
        ['Reminders.PlayAdhan', 'prayer'],
        ['Reminders.StopAdhan', null],
    ]);
});

it('resets the button when the adhan ends', function () {
    $screen = Native::visit('/reminders')->wait(0.2)->tap('adhan-play-prayer');

    $screen->call('adhanFinished', 'prayer');
    $screen->assertSet('playingAdhan', null);
});

it('says so when the adhan cannot be played', function () {
    $this->reminders->adhanPlays = false;

    Native::visit('/reminders')->wait(0.2)
        ->tap('adhan-play-prayer')
        ->assertSet('playingAdhan', null)
        ->assertSee('আজান চালানো গেল না। আবার চেষ্টা করুন।');
});

it('ships a photo for each azan page', function () {
    $plugin = base_path('packages/amal/reminders');
    $assets = json_decode(file_get_contents($plugin.'/nativephp.json'), true)['assets']['android'];

    foreach (['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'] as $prayer) {
        $source = "images/azan_{$prayer}.jpg";

        expect($assets[$source] ?? null)->toBe("res/drawable-nodpi/amal_azan_{$prayer}.jpg")
            ->and(getimagesize($plugin.'/resources/'.$source)[0])->toBe(1080);
    }
});

it('hands the phone every text of the azan page', function () {
    app(ReminderScheduler::class)->sync();

    $azan = collect($this->reminders->calls)->firstWhere(0, 'Reminders.Sync')[1]['labels']['azan'];

    expect(array_keys($azan['prayers']))->toBe(['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'])
        ->and($azan['prayers']['isha'])->toMatchArray(['name' => 'ইশা', 'source' => 'সহীহ মুসলিম, ৬৫৬'])
        ->and($azan['dua']['source'])->toBe('সহীহ বুখারী, ৬১৪')
        ->and($azan['prayed'])->toBe('নামাজ আদায় করেছি');
});

it('says why there is no location and opens the setting that helps', function (string $reason, string $page) {
    $bridge = Native::fakeBridge();

    Native::visit('/prayer')->wait(0.2)
        ->call('locationFailed', $reason)
        ->assertSee(__("prayer.gps_{$reason}"))
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'prayer-gps-settings'
            && ($node['props']['a11y_label'] ?? null) === __("prayer.gps_open_{$reason}"))
        ->tap('prayer-gps-settings')
        ->assertDontSee(__("prayer.gps_{$reason}"));

    $bridge->assertCalled('AmalDevice.OpenLocationSettings', fn (array $params): bool => $params['page'] === $page);
})->with([['off', 'location'], ['denied', 'app']]);

it('offers no setting when the phone just found no location', function () {
    Native::visit('/prayer')->wait(0.2)
        ->call('locationFailed', 'none')
        ->assertSee(__('prayer.gps_failed'))
        ->assertDontSee(__('prayer.gps_open_off'))
        ->assertDontSee(__('prayer.gps_open_denied'));
});
