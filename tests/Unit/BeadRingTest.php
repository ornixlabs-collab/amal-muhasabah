<?php

use App\Support\BeadRing;

it('places 33 beads evenly on the circle, the first at twelve o clock', function () {
    $ring = new BeadRing(beads: 33, diameter: 140, beadSize: 8);

    $positions = $ring->positions();

    expect($positions)->toHaveCount(33)
        ->and($positions[0])->toBe(['left' => 66.0, 'top' => 0.0]);
});

it('keeps every bead inside the ring box', function () {
    $ring = new BeadRing(beads: 33, diameter: 140, beadSize: 8);

    foreach ($ring->positions() as ['left' => $left, 'top' => $top]) {
        expect($left)->toBeGreaterThanOrEqual(0.0)->toBeLessThanOrEqual(132.0)
            ->and($top)->toBeGreaterThanOrEqual(0.0)->toBeLessThanOrEqual(132.0);
    }
});

it('fills beads in proportion to progress, rounding down until complete', function () {
    $ring = new BeadRing(beads: 33, diameter: 140, beadSize: 8);

    expect($ring->filledCount(0.0))->toBe(0)
        ->and($ring->filledCount(0.5))->toBe(16)
        ->and($ring->filledCount(0.99))->toBe(32)
        ->and($ring->filledCount(1.0))->toBe(33)
        ->and($ring->filledCount(1.7))->toBe(33);
});

it('shows at least one bead once anything is done', function () {
    expect((new BeadRing(beads: 33, diameter: 140, beadSize: 8))->filledCount(0.01))->toBe(1);
});
