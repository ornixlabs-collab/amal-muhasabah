<?php

use App\Models\MonthlyReflection;
use App\Services\ReflectionService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->reflections = app(ReflectionService::class);
});

it('returns an unsaved reflection keyed to the first of the month', function () {
    $reflection = $this->reflections->forMonth(CarbonImmutable::parse('2026-12-18'));

    expect($reflection->exists)->toBeFalse()->and($reflection->month->toDateString())->toBe('2026-12-01');
});

it('saves the niyyah and the notes separately for one month', function () {
    $this->reflections->save(CarbonImmutable::parse('2026-12-03'), 'niyyah', '  এই মাসে প্রতিদিন তাহাজ্জুদ  ');
    $this->reflections->save(CarbonImmutable::parse('2026-12-30'), 'notes', 'আলহামদুলিল্লাহ, ভালো মাস');
    $this->reflections->save(CarbonImmutable::parse('2026-12-30'), 'notes', '   ');

    $saved = MonthlyReflection::sole();

    expect($saved->niyyah)->toBe('এই মাসে প্রতিদিন তাহাজ্জুদ')->and($saved->notes)->toBeNull();
});

it('rejects an unknown field and text that is too long', function () {
    expect(fn () => $this->reflections->save(CarbonImmutable::parse('2026-12-03'), 'title', 'x'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->reflections->save(CarbonImmutable::parse('2026-12-03'), 'notes', str_repeat('ক', 2001)))->toThrow(ValidationException::class);
});
