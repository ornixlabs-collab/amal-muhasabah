<?php

use App\Support\AppTimezone;

it('uses the device timezone when it is a valid IANA name', function () {
    expect(AppTimezone::resolve('Europe/London'))->toBe('Europe/London');
});

it('falls back to Dhaka when the device gives no timezone', function () {
    expect(AppTimezone::resolve(null))->toBe('Asia/Dhaka')
        ->and(AppTimezone::resolve(''))->toBe('Asia/Dhaka');
});

it('falls back to Dhaka when the device timezone is not a known IANA name', function () {
    expect(AppTimezone::resolve('Mars/Olympus'))->toBe('Asia/Dhaka');
});
