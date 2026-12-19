<?php

namespace App\NativeComponents;

use App\Enums\AmalCategory;
use App\Enums\GoalStatus;
use App\Models\Goal;
use App\Services\GoalService;
use App\Support\Concerns\ConfirmsSave;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Concerns\PicksFromOptions;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\Concerns\ValidatesInput;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * Write or edit one goal. `/goals/new` starts a new one; after its first
 * save the screen keeps editing the saved goal.
 */
#[Lazy]
class GoalEditor extends NativeComponent
{
    use ConfirmsSave;
    use LoadsWithSkeleton;
    use PicksFromOptions;
    use ValidatesInput;

    /** Service field => property, so errors land on the right input. */
    private const ERROR_KEYS = [
        'start_date' => 'startDate',
        'end_date' => 'endDate',
    ];

    /** Route parameter: "new" or a goal id. */
    public string $goal = 'new';

    public bool $missing = false;

    public string $title = '';

    public string $category = '';

    public string $startDate = '';

    public ?string $endDate = null;

    public string $status = 'not_started';

    public int|float $progress = 0;

    public string $plan = '';

    public string $obstacles = '';

    public bool $confirmingDelete = false;

    public function mount(): void
    {
        $this->startDate = Date::today()->toDateString();

        if ($this->isNew()) {
            return;
        }

        $goal = $this->record();

        if ($goal === null) {
            $this->missing = true;

            return;
        }

        $this->title = $goal->title;
        $this->category = $goal->category->value ?? '';
        $this->startDate = $goal->start_date->toDateString();
        $this->endDate = $goal->end_date?->toDateString();
        $this->status = $goal->status->value;
        $this->progress = $goal->progress;
        $this->plan = (string) $goal->plan;
        $this->obstacles = (string) $goal->obstacles;
    }

    public function navTitle(): string
    {
        return $this->isNew() ? __('goals.new_title') : __('goals.edit_title');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function setCategory(string $label): void
    {
        $this->category = $this->valueForLabel(AmalCategory::cases(), $label) ?? '';
    }

    public function setStatus(string $label): void
    {
        $this->status = $this->valueForLabel(GoalStatus::cases(), $label) ?? $this->status;
    }

    /**
     * @throws ValidationException shown on the bound inputs by ValidatesInput
     */
    public function save(): void
    {
        $this->resetValidation();
        $this->clearSaveConfirmation();

        try {
            $goal = app(GoalService::class)->save($this->record(), [
                'title' => $this->title,
                'category' => $this->category === '' ? null : $this->category,
                'start_date' => $this->startDate,
                'end_date' => $this->endDate === '' ? null : $this->endDate,
                'status' => $this->status,
                'progress' => (int) round($this->progress),
                'plan' => $this->plan,
                'obstacles' => $this->obstacles,
            ]);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($this->onScreenKeys($exception->errors()));
        }

        $this->goal = (string) $goal->id;
        $this->progress = $goal->progress;
        $this->confirmSaved();
    }

    public function askDelete(): void
    {
        $this->confirmingDelete = true;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
    }

    public function delete(): void
    {
        $goal = $this->record();

        if ($goal !== null) {
            app(GoalService::class)->delete($goal);
        }

        $this->back();
    }

    protected function skeleton(): string
    {
        return 'form';
    }

    public function render(): View
    {
        return view('native.goal-editor', [
            ...$this->entrance(),
            'isNew' => $this->isNew(),
            'categoryOptions' => $this->optionalLabels(AmalCategory::cases()),
            'categoryLabel' => AmalCategory::tryFrom($this->category)?->label() ?? __('app.none'),
            'statusOptions' => GoalStatus::labels(),
            'statusLabel' => GoalStatus::tryFrom($this->status)?->label(),
            'progressPercent' => (int) round($this->progress),
            ...$this->saveFeedback(),
        ]);
    }

    private function isNew(): bool
    {
        return $this->goal === 'new';
    }

    private function record(): ?Goal
    {
        return $this->isNew() || ! ctype_digit($this->goal) ? null : Goal::find((int) $this->goal);
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @return array<string, list<string>>
     */
    private function onScreenKeys(array $errors): array
    {
        $mapped = [];

        foreach ($errors as $key => $messages) {
            $mapped[self::ERROR_KEYS[$key] ?? $key] = $messages;
        }

        return $mapped;
    }
}
