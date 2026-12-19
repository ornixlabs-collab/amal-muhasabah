<?php

use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00', 'Asia/Dhaka'));
});

function entranceOpacity(array $node): ?float
{
    $value = $node['props']['opacity'] ?? $node['style']['opacity'] ?? null;

    return $value === null ? null : (float) $value;
}

/** Scroll items (direct children of the screen's scroll-view) that fade in. */
function entranceItems(array $tree): array
{
    $found = [];
    $walk = function (array $node) use (&$walk, &$found): void {
        if (($node['props']['entrance'] ?? null) !== null || str_starts_with((string) ($node['ref'] ?? ''), 'enter-')) {
            $found[] = $node;
        }
        foreach ($node['children'] ?? [] as $child) {
            $walk($child);
        }
    };
    $walk($tree);

    return $found;
}

dataset('screens', [
    'today' => ['/'],
    'week' => ['/week'],
    'goals' => ['/goals'],
    'achievements' => ['/achievements'],
    'settings' => ['/settings'],
]);

it('draws the content faint first, then fades and slides it into place', function (string $uri) {
    $screen = Native::visit($uri);

    $items = entranceItems($screen->tree());
    expect($items)->not->toBeEmpty();
    foreach ($items as $item) {
        expect(entranceOpacity($item))->toBe(0.3)
            ->and((float) ($item['props']['translate-y'] ?? 0))->toBe(10.0);
    }

    $screen->wait(0.2);

    $items = entranceItems($screen->tree());
    foreach ($items as $item) {
        expect(entranceOpacity($item))->toBe(1.0)
            ->and((float) ($item['props']['translate-y'] ?? 0))->toBe(0.0)
            ->and((int) $item['props']['animate-duration'])->toBeGreaterThan(0);
    }
})->with('screens');

it('lets the cards on today finish one after another', function () {
    $durations = array_map(
        fn (array $item): int => (int) $item['props']['animate-duration'],
        entranceItems(Native::visit('/')->wait(0.2)->tree()),
    );

    expect($durations[1])->toBeGreaterThan($durations[0]);
});

it('stops redrawing once the content has settled', function () {
    $polls = fn ($screen): array => array_values(array_filter(
        Closure::bind(fn () => $this->bladePollDeadlines ?? [], $screen->instance(), $screen->instance()::class)(),
    ));

    $screen = Native::visit('/week')->wait(0.2);

    expect($polls($screen))->toBe([]);
});

it('shows content at once with reduce motion on', function () {
    config(['amal.motion.reduce_motion' => true]);

    $items = entranceItems(Native::visit('/')->tree());

    expect($items)->not->toBeEmpty();
    foreach ($items as $item) {
        expect(entranceOpacity($item))->toBe(1.0);
    }
});
