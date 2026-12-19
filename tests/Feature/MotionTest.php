<?php

use App\Support\Motion;

it('returns the configured duration in milliseconds', function () {
    config(['amal.motion.reduce_motion' => false, 'amal.motion.check_pop' => 260]);

    expect(Motion::ms('check_pop'))->toBe(260);
});

it('makes every animation instant when reduce motion is on', function () {
    config(['amal.motion.reduce_motion' => true]);

    expect(Motion::ms('check_pop'))->toBe(0)
        ->and(Motion::ms('progress'))->toBe(0)
        ->and(Motion::reduced())->toBeTrue();
});

it('falls back to zero for an unknown animation name', function () {
    expect(Motion::ms('does_not_exist'))->toBe(0);
});
