<?php

use App\Support\Reveal;

it('starts in the start pose, then reveals', function () {
    expect(Reveal::isRevealed(1_000, 1_000))->toBeFalse()
        ->and(Reveal::isRevealed(1_000, 1_000 + Reveal::ENTER_MS))->toBeTrue()
        ->and(Reveal::isRevealed(null, 5_000))->toBeTrue();
});

it('glows after the reveal until the glow ends', function () {
    expect(Reveal::isGlowing(1_000, 1_050))->toBeFalse()
        ->and(Reveal::isGlowing(1_000, 1_500))->toBeTrue()
        ->and(Reveal::isGlowing(1_000, 1_000 + Reveal::GLOW_END_MS))->toBeFalse()
        ->and(Reveal::isGlowing(null, 1_500))->toBeFalse();
});

it('keeps redrawing only while the entrance runs', function () {
    expect(Reveal::isRunning(null, 1_000))->toBeFalse()
        ->and(Reveal::isRunning(1_000, 1_100))->toBeTrue()
        ->and(Reveal::isRunning(1_000, 1_000 + Reveal::ENTER_MS * 2))->toBeFalse()
        ->and(Reveal::isRunning(1_000, 2_500, withGlow: true))->toBeTrue()
        ->and(Reveal::isRunning(1_000, 1_000 + Reveal::GLOW_END_MS + Reveal::ENTER_MS, withGlow: true))->toBeFalse();
});
