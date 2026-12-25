<?php

namespace App\Support\Prayer;

use App\Support\DateText;
use Carbon\CarbonImmutable;

/**
 * A stretch of the day when salah is prohibited (sunrise, zawal, sunset) or
 * when only nafl is held back (after Fajr or Asr has been prayed).
 */
final readonly class ProhibitedWindow
{
    public const STRICT = ['sunrise', 'zawal', 'sunset'];

    public function __construct(
        public string $kind,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {}

    public function isStrict(): bool
    {
        return in_array($this->kind, self::STRICT, true);
    }

    public function covers(CarbonImmutable $moment): bool
    {
        return $moment->greaterThanOrEqualTo($this->start) && $moment->lessThan($this->end);
    }

    /** "নিষিদ্ধ সময় · কোনো নামাজ নয়" or the nafl-only line. */
    public function title(): string
    {
        return __($this->isStrict() ? 'prayer.prohibited.strict' : 'prayer.prohibited.nafl');
    }

    /** What the window is and when it ends: "সূর্যোদয় · ৬:৫২ পর্যন্ত". */
    public function detail(): string
    {
        return __('prayer.prohibited.'.$this->kind).' · '.__('prayer.prohibited.until', ['time' => DateText::time($this->end)]);
    }
}
