<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * One notification or alarm the phone should show at a set moment. Handed
 * to the amal/reminders plugin, which arms it with Android's AlarmManager.
 */
final readonly class PlannedReminder
{
    public function __construct(
        public string $id,
        public CarbonImmutable $at,
        public string $channel,
        public string $title,
        public string $body,
        public string $route,
        public ?int $amalItemId = null,
        public ?string $detail = null,
        public ?string $note = null,
        /** The prayer whose azan page opens, for a reminder at the prayer time itself. */
        public ?string $adhan = null,
    ) {}

    /**
     * @return array{id: string, at: int, channel: string, title: string, body: string, route: string, amal_item_id: ?int, date: string, detail: ?string, note: ?string, adhan: ?string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'at' => $this->at->getTimestampMs(),
            'channel' => $this->channel,
            'title' => $this->title,
            'body' => $this->body,
            'route' => $this->route,
            'amal_item_id' => $this->amalItemId,
            'date' => $this->at->toDateString(),
            'detail' => $this->detail,
            'note' => $this->note,
            'adhan' => $this->adhan,
        ];
    }
}
