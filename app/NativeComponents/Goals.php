<?php

namespace App\NativeComponents;

use App\Services\GoalService;
use App\Services\ReflectionService;
use App\Support\Concerns\ConfirmsSave;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Concerns\ShowsTour;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\Concerns\ValidatesInput;
use Native\Mobile\Edge\Layouts\Builders\NavBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * Plan & Goals: this month's niyyah, the way into the monthly review, and
 * the list of goals.
 */
#[Lazy]
class Goals extends NativeComponent
{
    use ConfirmsSave;
    use LoadsWithSkeleton;
    use ShowsTour;

    /**
     * Where the tour's spots start among the scroll view's children: the
     * title, the niyyah, the monthly review, then the goals.
     *
     * @return array<string, int>
     */
    protected function tourSpotItems(): array
    {
        return ['niyyah' => 1, 'review' => 2, 'goals' => 3];
    }

    use ValidatesInput;

    public string $niyyah = '';

    public function mount(): void
    {
        $this->niyyah = (string) app(ReflectionService::class)->forMonth($this->today())->niyyah;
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
        return __('app.titles.goals');
    }

    public function saveNiyyah(): void
    {
        $this->resetValidation();
        $this->clearSaveConfirmation();

        app(ReflectionService::class)->save($this->today(), 'niyyah', $this->niyyah);

        $this->confirmSaved();
    }

    public function newGoal(): void
    {
        $this->navigate('/goals/new');
    }

    public function openGoal(int $goalId): void
    {
        $this->navigate("/goals/{$goalId}");
    }

    public function openReview(): void
    {
        $this->navigate('/review/'.$this->today()->format('Y-m'));
    }

    protected function skeleton(): string
    {
        return 'goals';
    }

    public function render(): View
    {
        return view('native.goals', [
            ...$this->tourCard('/goals'),
            ...$this->entrance(),
            'screenTitle' => $this->navTitle(),
            'month' => $this->today(),
            'goals' => app(GoalService::class)->all(),
            ...$this->saveFeedback(),
        ]);
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(Date::today()->toDateString());
    }
}
