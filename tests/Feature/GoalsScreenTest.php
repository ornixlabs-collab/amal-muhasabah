<?php

use App\Enums\GoalStatus;
use App\Models\Goal;
use App\Models\MonthlyReflection;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    Native::fakeBridge()->respondTo('SoftHaptics.Play', ['played' => true]);
});

function byRef(string $ref): Closure
{
    return fn (array $node): bool => ($node['ref'] ?? null) === $ref;
}

it('saves this month\'s niyyah and confirms it in the app', function () {
    Native::visit('/goals')
        ->assertSee('এই মাসের নিয়ত')
        ->assertSee('ডিসেম্বর ২০২৬')
        ->set('niyyah', 'প্রতিদিন তাহাজ্জুদ')
        ->tap('niyyah-save')
        ->wait(0.2)
        ->assertSee('নিয়ত সংরক্ষিত হয়েছে');

    expect(MonthlyReflection::sole()->niyyah)->toBe('প্রতিদিন তাহাজ্জুদ');
});

it('prefills the niyyah already written this month', function () {
    MonthlyReflection::factory()->create(['month' => '2026-12-01', 'niyyah' => 'সবর']);

    Native::visit('/goals')->assertSet('niyyah', 'সবর');
});

it('lists goals with their status and progress, or an empty note', function () {
    Native::visit('/goals')->assertElement('column', byRef('goals-empty'));

    $goal = Goal::factory()->create(['title' => 'সূরা মুলক মুখস্থ', 'status' => GoalStatus::InProgress, 'progress' => 40]);

    Native::visit('/goals')
        ->assertSee('সূরা মুলক মুখস্থ')
        ->assertSee('চলমান')
        ->assertSee('৪০%')
        ->assertSee('৩১ দিন')
        ->tap("goal-{$goal->id}")
        ->assertNavigatedTo("/goals/{$goal->id}");
});

it('opens a new goal and the monthly review', function () {
    Native::visit('/goals')->tap('goal-add')->assertNavigatedTo('/goals/new');
    Native::visit('/goals')->tap('goals-review')->assertNavigatedTo('/review/2026-12');
});

it('creates a goal and keeps editing it after the first save', function () {
    $screen = Native::visit('/goals/new')
        ->assertNavTitle('নতুন লক্ষ্য')
        ->assertTabBarHidden()
        ->set('title', 'প্রতিদিন ২ পৃষ্ঠা তিলাওয়াত')
        ->call('setCategory', 'কুরআন')
        ->call('setStatus', 'চলমান')
        ->set('startDate', '2026-12-20')
        ->set('endDate', '2027-01-18')
        ->set('progress', 25)
        ->set('plan', 'ফজরের পর')
        ->tap('goal-save')
        ->wait(0.2)
        ->assertSee('লক্ষ্য সংরক্ষিত হয়েছে');

    $goal = Goal::sole();

    expect($goal->title)->toBe('প্রতিদিন ২ পৃষ্ঠা তিলাওয়াত')
        ->and($goal->category->value)->toBe('quran')
        ->and($goal->status)->toBe(GoalStatus::InProgress)
        ->and($goal->progress)->toBe(25)
        ->and($goal->end_date->toDateString())->toBe('2027-01-18');

    $screen->assertSet('goal', (string) $goal->id)->set('progress', 50)->tap('goal-save');

    expect(Goal::count())->toBe(1)->and($goal->fresh()->progress)->toBe(50);
});

it('shows why a goal cannot be saved on its input', function () {
    Native::visit('/goals/new')
        ->tap('goal-save')
        ->assertSee('লক্ষ্যের নাম লিখুন');

    Native::visit('/goals/new')
        ->set('title', 'লক্ষ্য')
        ->set('startDate', '2026-12-20')
        ->set('endDate', '2026-12-10')
        ->tap('goal-save')
        ->assertSee('শেষের তারিখ শুরুর আগে হতে পারে না');

    expect(Goal::count())->toBe(0);
});

it('prefills a goal and fills its progress when it is marked done', function () {
    $goal = Goal::factory()->create(['progress' => 60]);

    Native::visit("/goals/{$goal->id}")
        ->assertNavTitle('লক্ষ্য')
        ->assertSet('title', 'সূরা মুলক মুখস্থ')
        ->assertSet('progress', 60)
        ->call('setStatus', 'সম্পন্ন')
        ->tap('goal-save')
        ->assertSet('progress', 100);

    expect($goal->fresh()->status)->toBe(GoalStatus::Done);
});

it('deletes a goal only after a second confirmation', function () {
    $goal = Goal::factory()->create();

    Native::visit("/goals/{$goal->id}")
        ->tap('goal-delete')
        ->assertSee('লক্ষ্যটি মুছে ফেলবেন?')
        ->tap('goal-delete-cancel')
        ->assertDontSee('লক্ষ্যটি মুছে ফেলবেন?');

    expect(Goal::count())->toBe(1);

    Native::visit("/goals/{$goal->id}")
        ->tap('goal-delete')
        ->tap('goal-delete-confirm')
        ->assertWentBack();

    expect(Goal::count())->toBe(0);
});

it('says so when a goal no longer exists', function () {
    Native::visit('/goals/999')->assertSee('লক্ষ্যটি পাওয়া যায়নি।')->assertMissingElement('pressable', byRef('goal-save'));
});

it('keeps the goal screens accessible', function () {
    Goal::factory()->create();

    Native::visit('/goals')->assertAccessible();
    Native::visit('/goals/new')->assertAccessible();
});

it('syncs the progress slider when it is let go, so dragging stays smooth', function () {
    Native::visit('/goals/new')->assertElement('slider', fn (array $node): bool => ($node['props']['sync_mode'] ?? null) === 'blur');
});
