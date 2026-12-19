<?php

use App\Models\Achievement;
use App\Models\Goal;
use Carbon\CarbonImmutable;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
});

/**
 * The first node with the given ref in a published tree.
 */
function findRef(?array $node, string $ref): ?array
{
    if ($node === null) {
        return null;
    }

    if (($node['ref'] ?? null) === $ref) {
        return $node;
    }

    foreach ($node['children'] ?? [] as $child) {
        if ($found = findRef($child, $ref)) {
            return $found;
        }
    }

    return null;
}

dataset('screens', [
    'today' => ['/'],
    'week' => ['/week'],
    'muhasabah' => ['/week/2026-12-19/muhasabah'],
    'history' => ['/muhasabah'],
    'goals' => ['/goals'],
    'new goal' => ['/goals/new'],
    'review' => ['/review/2026-12'],
    'achievements' => ['/achievements'],
    'new achievement' => ['/achievements/new'],
    'settings' => ['/settings'],
    'amal list' => ['/amal'],
]);

it('shows a pulsing skeleton first, then the screen', function (string $uri) {
    $bridge = Native::fakeBridge()->respondTo('SoftHaptics.Play', ['played' => true]);

    Native::visit($uri);

    $skeleton = findRef($bridge->publishes[0] ?? null, 'skeleton');

    expect($skeleton)->not->toBeNull()
        ->and($skeleton['props']['animate-loop'] ?? null)->toBeTrue()
        ->and($skeleton['props']['animate-duration'] ?? null)->toEqual(900)
        ->and(findRef($bridge->lastPublish(), 'skeleton'))->toBeNull();
})->with('screens');

it('shows editors for existing records with a skeleton too', function (string $model, string $path) {
    $bridge = Native::fakeBridge();
    $record = $model::factory()->create();

    Native::visit("{$path}/{$record->id}");

    expect(findRef($bridge->publishes[0], 'skeleton'))->not->toBeNull();
})->with([
    'goal' => [Goal::class, '/goals'],
    'achievement' => [Achievement::class, '/achievements'],
]);

it('holds the skeleton still when motion is reduced', function () {
    config(['amal.motion.reduce_motion' => true]);
    $bridge = Native::fakeBridge();

    Native::visit('/');

    $skeleton = findRef($bridge->publishes[0], 'skeleton');

    expect($skeleton['props']['animate-loop'] ?? false)->toBeFalse()
        ->and($skeleton['style']['opacity'] ?? $skeleton['props']['opacity'] ?? null)->toEqual(0.75);
});

it('draws the tab title in the skeleton at the same place as the page', function () {
    $tree = Native::visit('/week')->tree();

    expect(json_encode($tree, JSON_UNESCAPED_UNICODE))->toContain('screen-title')->toContain('সাপ্তাহিক হিসাব');
});
