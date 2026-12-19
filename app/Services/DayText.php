<?php

namespace App\Services;

use App\Data\ChecklistEntry;
use App\Data\ChecklistGroup;
use App\Support\BanglaNumber;
use App\Support\DateText;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

/**
 * A day's checklist as text to paste into a chat or a note: the dates, a
 * progress bar, then what was done and what is still left. *Stars* make
 * the headings bold in WhatsApp, Messenger and Telegram.
 */
class DayText
{
    private const BAR_CELLS = 10;

    public function __construct(
        private HijriCalendar $hijri,
        private Scoring $scoring,
    ) {}

    /**
     * @param  list<ChecklistGroup>  $groups
     */
    public function render(CarbonImmutable $day, array $groups): string
    {
        $entries = array_merge(...array_map(fn (ChecklistGroup $group): array => $group->entries, $groups));
        $done = array_values(array_filter($entries, fn (ChecklistEntry $entry): bool => $entry->isDone));
        $left = array_values(array_filter($entries, fn (ChecklistEntry $entry): bool => ! $entry->isDone));

        $blocks = [
            $this->heading($day),
            $this->summary($day, $groups),
            $this->list('✅ '.__('amal.copy.done'), $done),
            $this->list('⏳ '.__('amal.copy.left'), $left),
        ];

        return implode("\n\n", array_filter($blocks));
    }

    private function heading(CarbonImmutable $day): string
    {
        return implode("\n", ['*'.__('amal.copy.title').'*', DateText::long($day), $this->hijri->forDate($day)->label()]);
    }

    /**
     * @param  list<ChecklistGroup>  $groups
     */
    private function summary(CarbonImmutable $day, array $groups): string
    {
        $progress = $this->scoring->forGroups($groups);
        $filled = (int) round($progress->ratio() * self::BAR_CELLS);
        $isToday = $day->isSameDay(Date::now());

        return '*'.__('amal.copy.progress', [
            'when' => __($isToday ? 'amal.copy.today' : 'amal.copy.that_day'),
            'done' => BanglaNumber::fraction($progress->done, $progress->total),
            'percent' => BanglaNumber::percent($progress->ratio()),
        ]).'*'."\n".str_repeat('▰', $filled).str_repeat('▱', self::BAR_CELLS - $filled);
    }

    /**
     * @param  list<ChecklistEntry>  $entries
     */
    private function list(string $title, array $entries): ?string
    {
        if ($entries === []) {
            return null;
        }

        return '*'.$title."*\n".implode("\n", array_map(fn (ChecklistEntry $entry): string => '• '.$this->line($entry), $entries));
    }

    /** "কুরআন তিলাওয়াত, ৩৪ পৃষ্ঠা", "ফজর (জামাতে)", "ইস্তিগফার, ৩৩/১০০ বার" */
    private function line(ChecklistEntry $entry): string
    {
        $item = $entry->item;
        $text = $item->name;

        if ($item->isCounter() && $entry->count() > 0) {
            $amount = $entry->isDone ? BanglaNumber::digits($entry->count()) : BanglaNumber::fraction($entry->count(), $item->target_count);
            $text .= ', '.trim($amount.' '.$item->unit);
        }

        $notes = array_filter([
            $item->tag && $entry->isTagged() ? $item->tag : null,
            $entry->doneOnAnotherDay ? __('amal.today.this_week') : null,
        ]);

        return $notes === [] ? $text : $text.' ('.implode(', ', $notes).')';
    }
}
