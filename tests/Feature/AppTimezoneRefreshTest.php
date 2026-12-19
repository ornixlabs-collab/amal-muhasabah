<?php

use App\Support\AppTimezone;

describe('refresh', function () {
    beforeEach(fn () => AppTimezone::forget());
    afterEach(fn () => AppTimezone::forget());

    it('applies the device timezone to php and the app config', function () {
        $applied = AppTimezone::refresh(fn (): string => 'Asia/Dubai', now: 1_000);

        expect($applied)->toBe('Asia/Dubai')
            ->and(date_default_timezone_get())->toBe('Asia/Dubai')
            ->and(config('app.timezone'))->toBe('Asia/Dubai');
    });

    it('does not ask the device again within the recheck window', function () {
        $asks = 0;
        $device = function () use (&$asks): string {
            $asks++;

            return 'Asia/Dubai';
        };

        AppTimezone::refresh($device, now: 1_000);
        AppTimezone::refresh($device, now: 1_000 + AppTimezone::RECHECK_SECONDS - 1);

        expect($asks)->toBe(1);
    });

    it('picks up a changed device timezone once the window has passed', function () {
        AppTimezone::refresh(fn (): string => 'Asia/Dhaka', now: 1_000);
        $applied = AppTimezone::refresh(fn (): string => 'Europe/London', now: 1_000 + AppTimezone::RECHECK_SECONDS);

        expect($applied)->toBe('Europe/London')
            ->and(date_default_timezone_get())->toBe('Europe/London');
    });
});
