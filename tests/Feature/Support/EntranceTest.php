<?php

use App\Support\Entrance;

it('draws content faint and lowered on its first frame', function () {
    expect(Entrance::isEntering(1_000, 1_020))->toBeTrue()
        ->and(Entrance::opacity(true))->toBe(Entrance::START_OPACITY)
        ->and(Entrance::shift(true))->toBe(Entrance::START_SHIFT);
});

it('settles once the first redraw comes', function () {
    expect(Entrance::isEntering(1_000, 1_000 + Entrance::ENTER_MS))->toBeFalse()
        ->and(Entrance::opacity(false))->toBe(1.0)
        ->and(Entrance::shift(false))->toBe(0);
});

it('is settled when nothing has been shown yet', function () {
    expect(Entrance::isEntering(null, 5_000))->toBeFalse();
});

it('lets later cards finish a little later, up to a cap', function () {
    expect(Entrance::ms(0))->toBe(Entrance::BASE_MS)
        ->and(Entrance::ms(1))->toBe(Entrance::BASE_MS + Entrance::STAGGER_MS)
        ->and(Entrance::ms(99))->toBe(Entrance::BASE_MS + Entrance::STAGGER_MS * Entrance::MAX_STEPS);
});

it('skips the entrance with reduce motion on', function () {
    config(['amal.motion.reduce_motion' => true]);

    expect(Entrance::isEntering(1_000, 1_001))->toBeFalse()
        ->and(Entrance::ms(3))->toBe(0);
});
