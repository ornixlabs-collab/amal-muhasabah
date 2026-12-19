<?php

namespace App\NativeComponents;

use App\Data\BadgeStatus;
use App\Models\Achievement;
use App\Services\AchievementService;
use App\Services\MilestoneService;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Concerns\ShowsTour;
use App\Support\Haptic;
use App\Support\Reveal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Attributes\Locked;
use Native\Mobile\Edge\Layouts\Builders\NavBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * Milestone badges that unlock on their own, and the hand-written
 * achievements log. A badge unlocked since it was last shown turns in and
 * glows once.
 */
#[Lazy]
class Achievements extends NativeComponent
{
    use LoadsWithSkeleton;
    use ShowsTour;

    /**
     * Where the tour's spots start among the scroll view's children: the
     * title, the badges, then the log.
     *
     * @return array<string, int>
     */
    protected function tourSpotItems(): array
    {
        return ['badges' => 1, 'log' => 2];
    }

    /** @var list<string> badge keys playing their unlock animation */
    #[Locked]
    public array $celebrating = [];

    /** When the unlock animation started, in ms since the epoch. */
    #[Locked]
    public ?int $openedAtMs = null;

    /** @var list<BadgeStatus>|null */
    private ?array $statuses = null;

    /** @var Collection<int, Achievement>|null */
    private ?Collection $entries = null;

    public function mount(): void
    {
        $this->refreshBadges();
    }

    public function onResume(): void
    {
        $this->entries = null;
        $this->refreshBadges();
    }

    /** The title sits in the page (partials.screen-title), as on every tab. */
    public function navigationOptions(): ?NavBarOptions
    {
        return NavBarOptions::make()->hidden();
    }

    protected function titleInPage(): bool
    {
        return true;
    }

    public function navTitle(): string
    {
        return __('app.titles.achievements');
    }

    public function newAchievement(): void
    {
        $this->navigate('/achievements/new');
    }

    public function openAchievement(int $achievementId): void
    {
        $this->navigate("/achievements/{$achievementId}");
    }

    protected function skeleton(): string
    {
        return 'achievements';
    }

    public function render(): View
    {
        $now = Date::now()->getTimestampMs();

        return view('native.achievements', [
            ...$this->tourCard('/achievements'),
            ...$this->entrance(),
            'screenTitle' => $this->navTitle(),
            'statuses' => $this->statuses ??= app(MilestoneService::class)->evaluate(),
            'entries' => $this->entries ??= app(AchievementService::class)->log(),
            'revealed' => Reveal::isRevealed($this->openedAtMs, $now),
            'glowing' => Reveal::isGlowing($this->openedAtMs, $now),
            'animating' => Reveal::isRunning($this->openedAtMs, $now, withGlow: true),
        ]);
    }

    private function refreshBadges(): void
    {
        $milestones = app(MilestoneService::class);
        $this->statuses = $milestones->evaluate();

        $new = array_values(array_map(
            fn (BadgeStatus $status): string => $status->badge->value,
            array_filter($this->statuses, fn (BadgeStatus $status): bool => $status->isNew),
        ));

        if ($new === []) {
            return;
        }

        $this->celebrating = $new;
        $this->openedAtMs = Date::now()->getTimestampMs();
        $milestones->markSeen();
        Haptic::celebrate();
    }
}
