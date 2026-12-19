<?php

use App\Support\BanglaNumber;

it('converts every western digit to its bengali digit', function () {
    expect(BanglaNumber::digits('0123456789'))->toBe('০১২৩৪৫৬৭৮৯');
});

it('converts integers and keeps the minus sign', function () {
    expect(BanglaNumber::digits(2026))->toBe('২০২৬')
        ->and(BanglaNumber::digits(-15))->toBe('-১৫')
        ->and(BanglaNumber::digits(0))->toBe('০');
});

it('leaves non-digit characters untouched', function () {
    expect(BanglaNumber::digits('ফজর 05:12, ৫ ওয়াক্ত'))->toBe('ফজর ০৫:১২, ৫ ওয়াক্ত');
});

it('formats a percentage rounded to whole numbers', function () {
    expect(BanglaNumber::percent(0.874))->toBe('৮৭%')
        ->and(BanglaNumber::percent(1))->toBe('১০০%')
        ->and(BanglaNumber::percent(0))->toBe('০%');
});

it('clamps percentages outside the zero to one range', function () {
    expect(BanglaNumber::percent(1.4))->toBe('১০০%')
        ->and(BanglaNumber::percent(-0.2))->toBe('০%');
});

it('formats a progress fraction like 3/5', function () {
    expect(BanglaNumber::fraction(3, 5))->toBe('৩/৫');
});

it('turns bengali digits typed by the user back into western digits', function () {
    expect(BanglaNumber::toWestern('১০০'))->toBe('100')
        ->and(BanglaNumber::toWestern('৩3'))->toBe('33')
        ->and(BanglaNumber::toWestern('abc'))->toBe('abc');
});
