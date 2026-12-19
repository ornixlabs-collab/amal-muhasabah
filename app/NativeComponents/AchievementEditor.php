<?php

namespace App\NativeComponents;

use App\Enums\AmalCategory;
use App\Models\Achievement;
use App\Services\AchievementService;
use App\Support\Concerns\ConfirmsSave;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\Concerns\PicksFromOptions;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\Concerns\ValidatesInput;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * Write or edit one line of the achievements log. `/achievements/new`
 * starts a new line; after its first save the screen keeps editing it.
 */
#[Lazy]
class AchievementEditor extends NativeComponent
{
    use ConfirmsSave;
    use LoadsWithSkeleton;
    use PicksFromOptions;
    use ValidatesInput;

    /** Route parameter: "new" or an achievement id. */
    public string $achievement = 'new';

    public bool $missing = false;

    public string $date = '';

    public string $title = '';

    public string $category = '';

    public string $lesson = '';

    public bool $confirmingDelete = false;

    public function mount(): void
    {
        $this->date = Date::today()->toDateString();

        if ($this->isNew()) {
            return;
        }

        $entry = $this->record();

        if ($entry === null) {
            $this->missing = true;

            return;
        }

        $this->date = $entry->date->toDateString();
        $this->title = $entry->title;
        $this->category = $entry->category->value ?? '';
        $this->lesson = (string) $entry->lesson;
    }

    public function navTitle(): string
    {
        return $this->isNew() ? __('achievements.new_title') : __('achievements.edit_title');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function setCategory(string $label): void
    {
        $this->category = $this->valueForLabel(AmalCategory::cases(), $label) ?? '';
    }

    public function save(): void
    {
        $this->resetValidation();
        $this->clearSaveConfirmation();

        $entry = app(AchievementService::class)->save($this->record(), [
            'date' => $this->date,
            'title' => $this->title,
            'category' => $this->category === '' ? null : $this->category,
            'lesson' => $this->lesson,
        ]);

        $this->achievement = (string) $entry->id;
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
        $entry = $this->record();

        if ($entry !== null) {
            app(AchievementService::class)->delete($entry);
        }

        $this->back();
    }

    protected function skeleton(): string
    {
        return 'form';
    }

    public function render(): View
    {
        return view('native.achievement-editor', [
            ...$this->entrance(),
            'isNew' => $this->isNew(),
            'today' => Date::today()->toDateString(),
            'categoryOptions' => $this->optionalLabels(AmalCategory::cases()),
            'categoryLabel' => AmalCategory::tryFrom($this->category)?->label() ?? __('app.none'),
            ...$this->saveFeedback(),
        ]);
    }

    private function isNew(): bool
    {
        return $this->achievement === 'new';
    }

    private function record(): ?Achievement
    {
        return $this->isNew() || ! ctype_digit($this->achievement) ? null : Achievement::find((int) $this->achievement);
    }
}
