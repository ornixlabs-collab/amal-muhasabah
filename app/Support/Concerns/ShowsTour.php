<?php

namespace App\Support\Concerns;

use App\Support\AppTour;
use App\Support\Onboarding;

/**
 * The tour card's buttons, for the tabs it visits (partials tour-card).
 * Moving on opens the next step's tab the way the tab bar does.
 */
trait ShowsTour
{
    public function tourNext(): void
    {
        $route = AppTour::next();

        $route === null ? $this->leaveTour() : $this->replace($route);
    }

    public function tourBack(): void
    {
        $this->replace(AppTour::previous());
    }

    public function tourSkip(): void
    {
        AppTour::stop();
        $this->leaveTour();
    }

    /** Someone still setting up (tour opened from the welcome) goes back there. */
    private function leaveTour(): void
    {
        if (Onboarding::isDue()) {
            $this->replace('/welcome');
        }
    }

    /**
     * The card for this tab, and the scroll item its first lit spot sits in
     * (null: the page keeps its own scroll).
     *
     * @param  array<string, int>|null  $spotItems  where each spot starts, when
     *                                              it depends on what the page holds
     * @return array{tour: array<string, mixed>|null, tourScrollTo: ?int}
     */
    protected function tourCard(string $route, ?array $spotItems = null): array
    {
        $tour = AppTour::card($route);
        $items = array_intersect_key($spotItems ?? $this->tourSpotItems(), array_flip($tour['spots'] ?? []));

        return [
            'tour' => $tour,
            'tourScrollTo' => $items === [] ? null : min($items),
        ];
    }

    /**
     * Which scroll-view child (counted from 0) each of this page's spots
     * starts at.
     *
     * @return array<string, int>
     */
    protected function tourSpotItems(): array
    {
        return [];
    }
}
