<?php

use App\Enums\AmalCategory;
use App\Enums\AmalKind;
use App\Enums\AmalSchedule;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\AmalListService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    AmalItem::query()->delete();
    $this->list = app(AmalListService::class);
});

/**
 * @return list<string>
 */
function namesIn(AmalCategory $category): array
{
    return AmalItem::activeInJournalOrder()
        ->filter(fn (AmalItem $item): bool => $item->category === $category)
        ->pluck('name')
        ->values()
        ->all();
}

function validInput(array $overrides = []): array
{
    return [
        'name' => 'চাশত',
        'note' => null,
        'category' => AmalCategory::SunnahSalah->value,
        'kind' => AmalKind::Check->value,
        'target_count' => 1,
        'unit' => null,
        'schedule' => AmalSchedule::Daily->value,
        'schedule_days' => [],
        'is_active' => true,
        ...$overrides,
    ];
}

it('adds a new amal at the end of its category', function () {
    AmalItem::factory()->create(['name' => 'বিতর', 'category' => AmalCategory::SunnahSalah, 'sort_order' => 0]);

    $this->list->create(validInput());

    expect(namesIn(AmalCategory::SunnahSalah))->toBe(['বিতর', 'চাশত']);
});

it('trims the name and rejects an empty one', function () {
    $this->list->create(validInput(['name' => '   ']));
})->throws(ValidationException::class);

it('requires at least one weekday for a specific-days schedule', function () {
    $this->list->create(validInput(['schedule' => AmalSchedule::Days->value, 'schedule_days' => []]));
})->throws(ValidationException::class);

it('requires a counter target of at least one', function () {
    $this->list->create(validInput(['kind' => AmalKind::Counter->value, 'target_count' => 0]));
})->throws(ValidationException::class);

it('stores sorted unique weekdays for a specific-days schedule', function () {
    $item = $this->list->create(validInput(['schedule' => AmalSchedule::Days->value, 'schedule_days' => [4, 1, 4]]));

    expect($item->schedule_days)->toBe([1, 4]);
});

it('forgets weekdays and forces a target of one when they no longer apply', function () {
    $item = $this->list->create(validInput(['schedule' => AmalSchedule::Daily->value, 'schedule_days' => [1], 'target_count' => 50]));

    expect($item->schedule_days)->toBeNull()
        ->and($item->target_count)->toBe(1);
});

it('moves an item up and down within its category', function () {
    foreach (['ক', 'খ', 'গ'] as $position => $name) {
        AmalItem::factory()->create(['name' => $name, 'category' => AmalCategory::Dhikr, 'sort_order' => $position]);
    }
    $last = AmalItem::where('name', 'গ')->sole();

    $this->list->moveUp($last);
    expect(namesIn(AmalCategory::Dhikr))->toBe(['ক', 'গ', 'খ']);

    $this->list->moveDown($last->fresh());
    expect(namesIn(AmalCategory::Dhikr))->toBe(['ক', 'খ', 'গ']);
});

it('does nothing when moving the first item up or the last item down', function () {
    $first = AmalItem::factory()->create(['name' => 'ক', 'category' => AmalCategory::Dhikr, 'sort_order' => 0]);
    $last = AmalItem::factory()->create(['name' => 'খ', 'category' => AmalCategory::Dhikr, 'sort_order' => 1]);

    $this->list->moveUp($first);
    $this->list->moveDown($last);

    expect(namesIn(AmalCategory::Dhikr))->toBe(['ক', 'খ']);
});

it('moves an item to the end of its new category when the category changes', function () {
    $quran = AmalItem::factory()->create(['name' => 'তিলাওয়াত', 'category' => AmalCategory::Quran, 'sort_order' => 0]);
    AmalItem::factory()->create(['name' => 'ইস্তিগফার', 'category' => AmalCategory::Dhikr, 'sort_order' => 0]);

    $this->list->update($quran, validInput(['name' => 'তিলাওয়াত', 'category' => AmalCategory::Dhikr->value]));

    expect(namesIn(AmalCategory::Dhikr))->toBe(['ইস্তিগফার', 'তিলাওয়াত']);
});

it('deletes an item together with its logs', function () {
    $item = AmalItem::factory()->create();
    DailyLog::factory()->for($item, 'item')->create();

    $this->list->delete($item);

    expect(AmalItem::count())->toBe(0)->and(DailyLog::count())->toBe(0);
});

it('accepts a counter target typed in bengali digits', function () {
    $item = $this->list->create(validInput(['kind' => AmalKind::Counter->value, 'target_count' => '১০০']));

    expect($item->target_count)->toBe(100);
});
