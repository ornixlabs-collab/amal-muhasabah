<?php

use App\Enums\AmalCategory;
use App\Enums\GoalStatus;
use App\Models\Goal;
use App\Services\GoalService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    $this->goals = app(GoalService::class);
});

function goalInput(array $overrides = []): array
{
    return [
        'title' => '  সূরা মুলক মুখস্থ  ',
        'category' => 'quran',
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'status' => 'in_progress',
        'progress' => 40,
        'plan' => ' প্রতিদিন ফজরের পর ৩ আয়াত ',
        'obstacles' => '',
        ...$overrides,
    ];
}

it('saves a new goal with trimmed text', function () {
    $goal = $this->goals->save(null, goalInput());

    expect($goal->exists)->toBeTrue()
        ->and($goal->title)->toBe('সূরা মুলক মুখস্থ')
        ->and($goal->category)->toBe(AmalCategory::Quran)
        ->and($goal->status)->toBe(GoalStatus::InProgress)
        ->and($goal->plan)->toBe('প্রতিদিন ফজরের পর ৩ আয়াত')
        ->and($goal->obstacles)->toBeNull()
        ->and($goal->durationDays())->toBe(31);
});

it('updates an existing goal', function () {
    $goal = Goal::factory()->create();

    $this->goals->save($goal, goalInput(['title' => 'নতুন শিরোনাম', 'progress' => 70]));

    expect($goal->fresh()->title)->toBe('নতুন শিরোনাম')->and($goal->fresh()->progress)->toBe(70);
});

it('fills progress when a goal is marked done', function () {
    $goal = $this->goals->save(null, goalInput(['status' => 'done', 'progress' => 60]));

    expect($goal->progress)->toBe(100);
});

it('rejects a goal without a title, a bad status or an end before its start', function (array $overrides, string $field) {
    try {
        $this->goals->save(null, goalInput($overrides));
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($field);
    }
})->with([
    'no title' => [['title' => '   '], 'title'],
    'bad status' => [['status' => 'someday'], 'status'],
    'bad category' => [['category' => 'sports'], 'category'],
    'end before start' => [['end_date' => '2026-11-30'], 'end_date'],
    'progress over 100' => [['progress' => 120], 'progress'],
]);

it('lists running goals first and finished ones last', function () {
    $done = Goal::factory()->create(['status' => GoalStatus::Done]);
    $paused = Goal::factory()->create(['status' => GoalStatus::Paused]);
    $running = Goal::factory()->create(['status' => GoalStatus::InProgress]);
    $waiting = Goal::factory()->create(['status' => GoalStatus::NotStarted]);

    expect($this->goals->all()->modelKeys())->toBe([$running->id, $waiting->id, $paused->id, $done->id]);
});

it('deletes a goal', function () {
    $goal = Goal::factory()->create();

    $this->goals->delete($goal);

    expect(Goal::count())->toBe(0);
});
