<?php

use App\Enums\Badge;
use App\Models\Achievement;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Models\Milestone;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    AmalItem::query()->delete();
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    $this->bridge = Native::fakeBridge()->respondTo('SoftHaptics.Play', ['played' => true]);
});

function achievementRef(string $ref): Closure
{
    return fn (array $node): bool => ($node['ref'] ?? null) === $ref;
}

it('shows every milestone with its progress', function () {
    Native::visit('/achievements')
        ->assertSee('মাইলফলক')
        ->assertSee('৪০ দিন ফজর')
        ->assertSee('০/৪০')
        ->assertSee('কুরআন খতম');

    $this->bridge->assertNotCalled('SoftHaptics.Play');
});

it('celebrates a newly reached milestone once, turning it upright as it grows', function () {
    $tahajjud = AmalItem::factory()->create(['key' => 'tahajjud']);
    foreach (range(0, 6) as $back) {
        DailyLog::factory()->for($tahajjud, 'item')->create(['date' => CarbonImmutable::parse('2026-12-25')->subDays($back)->toDateString(), 'done' => true]);
    }

    $screen = Native::visit('/achievements')
        ->assertSee('নতুন মাইলফলক!')
        ->assertElement('column', fn (array $node): bool => ($node['props']['rotate'] ?? null) == -180);

    $this->bridge->assertCalled('SoftHaptics.Play', fn (array $params): bool => $params['style'] === 'celebrate');
    expect(Milestone::sole()->seen_at)->not->toBeNull();

    $screen->wait(0.2)->assertMissingElement('column', fn (array $node): bool => ($node['props']['rotate'] ?? null) == -180);

    Native::visit('/achievements')->assertDontSee('নতুন মাইলফলক!');
    $this->bridge->assertCalledTimes('SoftHaptics.Play', 1);
});

it('shows an unlocked milestone with its date', function () {
    Milestone::factory()->create(['key' => Badge::Muhasabah4, 'unlocked_on' => '2026-12-19', 'seen_at' => now()]);

    Native::visit('/achievements')->assertSee('১৯ ডিসেম্বর ২০২৬ অর্জিত');
});

it('lists the log and opens entries', function () {
    Native::visit('/achievements')->assertElement('column', achievementRef('achievements-empty'));

    $entry = Achievement::factory()->create(['title' => 'প্রথম খতম', 'lesson' => 'ধীরে ধীরে']);

    Native::visit('/achievements')
        ->assertSee('প্রথম খতম')
        ->assertSee('ধীরে ধীরে')
        ->tap("achievement-{$entry->id}")
        ->assertNavigatedTo("/achievements/{$entry->id}");

    Native::visit('/achievements')->tap('achievement-add')->assertNavigatedTo('/achievements/new');
});

it('writes an achievement and refuses a future date', function () {
    Native::visit('/achievements/new')
        ->assertNavTitle('নতুন অর্জন')
        ->assertSet('date', '2026-12-25')
        ->set('title', 'প্রথম খতম')
        ->call('setCategory', 'কুরআন')
        ->set('lesson', 'শুকরিয়া')
        ->tap('achievement-save')
        ->wait(0.2)
        ->assertSee('অর্জন সংরক্ষিত হয়েছে');

    expect(Achievement::sole()->category->value)->toBe('quran');

    Native::visit('/achievements/new')
        ->set('title', 'আগামীকাল')
        ->set('date', '2026-12-26')
        ->tap('achievement-save')
        ->assertSee('ভবিষ্যতের তারিখ দেওয়া যাবে না');

    expect(Achievement::count())->toBe(1);
});

it('edits and deletes an achievement', function () {
    $entry = Achievement::factory()->create();

    Native::visit("/achievements/{$entry->id}")
        ->assertSet('title', 'পুরো সপ্তাহ ফজর জামাতে')
        ->tap('achievement-delete')
        ->tap('achievement-delete-confirm')
        ->assertWentBack();

    expect(Achievement::count())->toBe(0);
});

it('is accessible', function () {
    Achievement::factory()->create();

    Native::visit('/achievements')->assertAccessible();
    Native::visit('/achievements/new')->assertAccessible();
});

it('shows an achievement written elsewhere when the tab comes back', function () {
    $screen = Native::visit('/achievements');

    Achievement::factory()->create(['title' => 'নতুন লেখা']);

    $screen->call('onResume')->assertSee('নতুন লেখা');
});
