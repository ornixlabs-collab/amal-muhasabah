<?php

namespace App\NativeComponents;

use App\Enums\AmalCategory;
use App\Enums\AmalKind;
use App\Enums\AmalSchedule;
use App\Models\AmalItem;
use App\Services\AmalListService;
use App\Support\Concerns\LoadsWithSkeleton;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\Concerns\ValidatesInput;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * Edit the amal list: add, rename, re-categorise, change kind/schedule,
 * pause, reorder and delete. Editing happens in a bottom sheet.
 */
#[Lazy]
class AmalList extends NativeComponent
{
    use LoadsWithSkeleton;
    use ValidatesInput;

    public bool $sheetOpen = false;

    public ?int $editingId = null;

    public bool $confirmingDelete = false;

    public string $name = '';

    public string $note = '';

    public string $category = '';

    public string $kind = '';

    public string $targetCount = '1';

    public string $unit = '';

    public string $schedule = '';

    /** @var list<int> 0 = Sunday … 6 = Saturday */
    public array $days = [];

    public bool $isActive = true;

    public function navTitle(): string
    {
        return __('amal.editor.title');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function create(): void
    {
        $this->fillForm(new AmalItem([
            'category' => AmalCategory::FardSalah,
            'kind' => AmalKind::Check,
            'schedule' => AmalSchedule::Daily,
            'target_count' => 1,
            'is_active' => true,
        ]));
        $this->editingId = null;
        $this->sheetOpen = true;
    }

    public function edit(int $itemId): void
    {
        $item = AmalItem::find($itemId);

        if ($item === null) {
            return;
        }

        $this->fillForm($item);
        $this->editingId = $item->id;
        $this->sheetOpen = true;
    }

    public function closeSheet(): void
    {
        $this->sheetOpen = false;
        $this->confirmingDelete = false;
        $this->resetValidation();
    }

    public function setCategory(string $label): void
    {
        $this->category = $this->valueForLabel(AmalCategory::cases(), $label) ?? $this->category;
    }

    public function setKind(string $label): void
    {
        $this->kind = $this->valueForLabel(AmalKind::cases(), $label) ?? $this->kind;
    }

    public function setSchedule(string $label): void
    {
        $this->schedule = $this->valueForLabel(AmalSchedule::cases(), $label) ?? $this->schedule;
    }

    public function toggleDay(int $day): void
    {
        $this->days = in_array($day, $this->days, true)
            ? array_values(array_diff($this->days, [$day]))
            : [...$this->days, $day];
    }

    /**
     * @throws ValidationException shown on the bound inputs by ValidatesInput
     */
    public function save(): void
    {
        $this->resetValidation();
        $service = app(AmalListService::class);
        $input = $this->formInput();

        try {
            $item = $this->editingId === null ? null : AmalItem::find($this->editingId);
            $item === null ? $service->create($input) : $service->update($item, $input);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($this->formKeys($exception->errors()));
        }

        $this->closeSheet();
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
        $item = $this->editingId === null ? null : AmalItem::find($this->editingId);

        if ($item !== null) {
            app(AmalListService::class)->delete($item);
        }

        $this->closeSheet();
    }

    public function moveUp(int $itemId): void
    {
        $item = AmalItem::find($itemId);

        if ($item !== null) {
            app(AmalListService::class)->moveUp($item);
        }
    }

    public function moveDown(int $itemId): void
    {
        $item = AmalItem::find($itemId);

        if ($item !== null) {
            app(AmalListService::class)->moveDown($item);
        }
    }

    protected function skeleton(): string
    {
        return 'list';
    }

    public function render(): View
    {
        return view('native.amal-list', [
            ...$this->entrance(),
            'sections' => $this->sections(),
            'categoryOptions' => array_map(fn (AmalCategory $case): string => $case->label(), AmalCategory::cases()),
            'kindOptions' => array_map(fn (AmalKind $case): string => $case->label(), AmalKind::cases()),
            'scheduleOptions' => array_map(fn (AmalSchedule $case): string => $case->label(), AmalSchedule::cases()),
            'categoryLabel' => AmalCategory::tryFrom($this->category)?->label(),
            'kindLabel' => AmalKind::tryFrom($this->kind)?->label(),
            'scheduleLabel' => AmalSchedule::tryFrom($this->schedule)?->label(),
            'weekdays' => __('amal.weekdays'),
        ]);
    }

    /**
     * Every item (paused ones too), grouped by journal category.
     *
     * @return Collection<int, array{category: AmalCategory, items: Collection<int, AmalItem>}>
     */
    private function sections(): Collection
    {
        $items = AmalItem::query()->orderBy('sort_order')->orderBy('id')->get();

        return collect(AmalCategory::cases())
            ->map(fn (AmalCategory $category): array => [
                'category' => $category,
                'items' => $items->filter(fn (AmalItem $item): bool => $item->category === $category)->values(),
            ])
            ->filter(fn (array $section): bool => $section['items']->isNotEmpty())
            ->values();
    }

    private function fillForm(AmalItem $item): void
    {
        $this->name = $item->name ?? '';
        $this->note = $item->note ?? '';
        $this->category = $item->category->value;
        $this->kind = $item->kind->value;
        $this->targetCount = (string) $item->target_count;
        $this->unit = $item->unit ?? '';
        $this->schedule = $item->schedule->value;
        $this->days = $item->schedule_days ?? [];
        $this->isActive = $item->is_active;
        $this->confirmingDelete = false;
        $this->resetValidation();
    }

    /**
     * @return array<string, mixed>
     */
    private function formInput(): array
    {
        return [
            'name' => $this->name,
            'note' => $this->note,
            'category' => $this->category,
            'kind' => $this->kind,
            'target_count' => $this->targetCount,
            'unit' => $this->unit,
            'schedule' => $this->schedule,
            'schedule_days' => $this->days,
            'is_active' => $this->isActive,
        ];
    }

    /**
     * Rename service field keys to this screen's property names so each
     * message lands on the input bound to that property.
     *
     * @param  array<string, list<string>>  $errors
     * @return array<string, list<string>>
     */
    private function formKeys(array $errors): array
    {
        $map = ['target_count' => 'targetCount', 'schedule_days' => 'days'];
        $renamed = [];

        foreach ($errors as $key => $messages) {
            $root = explode('.', $key)[0];
            $renamed[$map[$root] ?? $root] = $messages;
        }

        return $renamed;
    }

    /**
     * @param  list<AmalCategory|AmalKind|AmalSchedule>  $cases
     */
    private function valueForLabel(array $cases, string $label): ?string
    {
        foreach ($cases as $case) {
            if ($case->label() === $label) {
                return $case->value;
            }
        }

        return null;
    }
}
