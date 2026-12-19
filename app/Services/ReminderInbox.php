<?php

namespace App\Services;

use Amal\Reminders\Facades\Reminders;
use App\Models\AmalItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Applies the "done" buttons pressed on notifications while the app was
 * closed: each ticks its amal for the reminder's day.
 */
class ReminderInbox
{
    public function __construct(private AmalLogger $logger) {}

    /**
     * @return list<string> names of the amal ticked
     */
    public function collect(): array
    {
        $ticked = [];

        foreach (Reminders::drain() as $entry) {
            $item = AmalItem::query()->find($entry['amal_item_id']);

            if ($item === null || ! $item->is_active) {
                continue;
            }

            try {
                $this->logger->complete($item, CarbonImmutable::parse($entry['date']));
                $ticked[] = $item->name;
            } catch (InvalidArgumentException $exception) {
                Log::info('Ignored a done button for a future day.', ['entry' => $entry, 'error' => $exception->getMessage()]);
            }
        }

        return $ticked;
    }
}
