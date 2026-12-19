<?php

use App\Enums\AmalCategory;
use App\Models\Achievement;
use App\Services\AchievementService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    $this->achievements = app(AchievementService::class);
});

it('logs an achievement with its lesson', function () {
    $entry = $this->achievements->save(null, [
        'date' => '2026-12-24',
        'title' => ' প্রথম খতম ',
        'category' => 'quran',
        'lesson' => ' ধীরে ধীরে, প্রতিদিন ',
    ]);

    expect($entry->title)->toBe('প্রথম খতম')
        ->and($entry->category)->toBe(AmalCategory::Quran)
        ->and($entry->lesson)->toBe('ধীরে ধীরে, প্রতিদিন')
        ->and($entry->date->toDateString())->toBe('2026-12-24');
});

it('does not log an achievement in the future or without a title', function (array $input, string $field) {
    try {
        $this->achievements->save(null, ['date' => '2026-12-24', 'title' => 'খতম', 'category' => null, 'lesson' => null, ...$input]);
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($field);
    }
})->with([
    'future' => [['date' => '2026-12-26'], 'date'],
    'no title' => [['title' => ''], 'title'],
]);

it('lists the log newest first and deletes entries', function () {
    $old = Achievement::factory()->create(['date' => '2026-11-01']);
    $new = Achievement::factory()->create(['date' => '2026-12-20']);

    expect($this->achievements->log()->modelKeys())->toBe([$new->id, $old->id]);

    $this->achievements->delete($old);

    expect(Achievement::count())->toBe(1);
});
