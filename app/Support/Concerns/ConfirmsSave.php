<?php

namespace App\Support\Concerns;

use App\Support\Haptic;
use App\Support\SaveFeedback;
use Illuminate\Support\Facades\Date;
use Native\Mobile\Attributes\Locked;

/**
 * The in-app "saved" confirmation: the save button turns gold and a ribbon
 * eases in at the top (partials save-button and save-ribbon).
 */
trait ConfirmsSave
{
    /** When the last save succeeded, in ms since the epoch. */
    #[Locked]
    public ?int $savedAtMs = null;

    protected function confirmSaved(): void
    {
        $this->savedAtMs = Date::now()->getTimestampMs();
        Haptic::success();
    }

    /** Close button: send the ribbon away now, easing out as it would anyway. */
    public function dismissSaved(): void
    {
        if ($this->savedAtMs !== null) {
            $this->savedAtMs = Date::now()->getTimestampMs() - SaveFeedback::LEAVE_AT_MS;
        }
    }

    protected function clearSaveConfirmation(): void
    {
        $this->savedAtMs = null;
    }

    /**
     * @return array{feedback: string}
     */
    protected function saveFeedback(): array
    {
        return ['feedback' => SaveFeedback::phase($this->savedAtMs, Date::now()->getTimestampMs())];
    }
}
