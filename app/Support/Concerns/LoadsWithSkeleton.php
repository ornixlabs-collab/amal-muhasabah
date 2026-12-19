<?php

namespace App\Support\Concerns;

use App\Support\Entrance;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Attributes\Locked;
use Native\Mobile\Edge\Element;

/**
 * For #[Lazy] screens: the skeleton drawn the moment the screen opens,
 * before mount() and the first render run. Name it in skeleton(); the view
 * lives in resources/views/native/skeletons.
 *
 * The content then arrives gently (App\Support\Entrance): pass entrance()
 * to the view and include native.partials.entrance-poll there.
 */
trait LoadsWithSkeleton
{
    /** When the content was first drawn, in ms since the epoch. */
    #[Locked]
    public ?int $contentShownAtMs = null;

    abstract protected function skeleton(): string;

    protected function placeholder(): Element|View
    {
        return view('native.skeletons.'.$this->skeleton(), [
            'pageTitle' => $this->titleInPage() ? $this->navTitle() : null,
        ]);
    }

    /** Tabs draw their title in the page; their skeleton draws it too. */
    protected function titleInPage(): bool
    {
        return false;
    }

    /**
     * @return array{entering: bool}
     */
    protected function entrance(): array
    {
        $now = Date::now()->getTimestampMs();
        $this->contentShownAtMs ??= $now;

        return ['entering' => Entrance::isEntering($this->contentShownAtMs, $now)];
    }
}
