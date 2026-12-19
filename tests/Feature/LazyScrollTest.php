<?php

use App\Models\AmalItem;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

/**
 * On Android a scroll-view is a LazyColumn with one lazy item per direct
 * child, so only the children on screen are built. A screen that wraps
 * everything in one column builds its whole tree on every tab switch.
 */
function scrollItems(array $tree, string $ref): array
{
    $find = function (array $node) use (&$find, $ref): ?array {
        if (($node['ref'] ?? null) === $ref) {
            return $node;
        }

        foreach ($node['children'] ?? [] as $child) {
            if ($found = $find($child)) {
                return $found;
            }
        }

        return null;
    };

    $scroll = $find($tree);

    expect($scroll)->not->toBeNull()
        ->and($scroll['type'])->toBe('scroll_view');

    return $scroll['children'] ?? [];
}

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00', 'Asia/Dhaka'));
});

it('gives every amal row of the week grid its own scroll item', function () {
    $rows = AmalItem::query()->count();

    $items = scrollItems(Native::visit('/week')->tree(), 'week-screen');

    // Switcher, score and muhasabah cards, grid header and footer, then a
    // heading per category and one item per amal.
    expect(count($items))->toBeGreaterThan($rows + 5);
});

it('keeps the week grid rows tappable after splitting them into items', function () {
    $item = AmalItem::query()->orderBy('id')->first();

    Native::visit('/week')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === "cell-{$item->id}-2026-12-22");
});

it('gives every amal group on today its own scroll item', function () {
    $items = scrollItems(Native::visit('/')->tree(), 'today-screen');

    $groups = array_filter($items, fn (array $node): bool => str_starts_with(
        (string) collect($node['children'] ?? [])->pluck('ref')->first(),
        'group-',
    ));

    expect(count($items))->toBeGreaterThan(4)
        ->and($groups)->not->toBeEmpty();
});
