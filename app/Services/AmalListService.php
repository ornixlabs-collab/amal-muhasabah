<?php

namespace App\Services;

use App\Enums\AmalCategory;
use App\Enums\AmalKind;
use App\Enums\AmalSchedule;
use App\Models\AmalItem;
use App\Support\BanglaNumber;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Edits the user's amal list: add, change, reorder, pause, delete.
 * Order is kept per category as 0..n-1 in sort_order.
 */
class AmalListService
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): AmalItem
    {
        $attributes = $this->validated($input);

        return AmalItem::create([
            ...$attributes,
            'sort_order' => $this->nextPositionIn($attributes['category']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(AmalItem $item, array $input): AmalItem
    {
        $attributes = $this->validated($input);
        $movesCategory = $attributes['category'] !== $item->category;

        return DB::transaction(function () use ($item, $attributes, $movesCategory): AmalItem {
            $oldCategory = $item->category;

            $item->fill([
                ...$attributes,
                'sort_order' => $movesCategory ? $this->nextPositionIn($attributes['category']) : $item->sort_order,
            ])->save();

            if ($movesCategory) {
                $this->renumber($oldCategory);
            }

            return $item;
        });
    }

    public function delete(AmalItem $item): void
    {
        DB::transaction(function () use ($item): void {
            $category = $item->category;
            $item->delete();
            $this->renumber($category);
        });
    }

    public function moveUp(AmalItem $item): void
    {
        $this->move($item, -1);
    }

    public function moveDown(AmalItem $item): void
    {
        $this->move($item, 1);
    }

    /**
     * @return array{name: string, note: ?string, category: AmalCategory, kind: AmalKind, target_count: int, unit: ?string, schedule: AmalSchedule, schedule_days: ?list<int>, is_active: bool}
     *
     * @throws ValidationException
     */
    private function validated(array $input): array
    {
        $input['name'] = trim((string) ($input['name'] ?? ''));
        // A blank note or unit is kept as '' (not NULL): NULL on a seeded item
        // means "show the default text", '' means the user cleared it.
        $input['note'] = trim((string) ($input['note'] ?? ''));
        $input['unit'] = trim((string) ($input['unit'] ?? ''));

        if (isset($input['target_count']) && is_string($input['target_count'])) {
            $input['target_count'] = trim(BanglaNumber::toWestern($input['target_count']));
        }

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:80'],
            'category' => ['required', Rule::enum(AmalCategory::class)],
            'kind' => ['required', Rule::enum(AmalKind::class)],
            'target_count' => ['exclude_unless:kind,'.AmalKind::Counter->value, 'required', 'integer', 'min:1', 'max:100000'],
            'unit' => ['nullable', 'string', 'max:20'],
            'schedule' => ['required', Rule::enum(AmalSchedule::class)],
            'schedule_days' => ['exclude_unless:schedule,'.AmalSchedule::Days->value, 'required', 'array', 'min:1'],
            'schedule_days.*' => ['integer', 'between:0,6'],
            'is_active' => ['boolean'],
        ], [
            'name.required' => __('amal.editor.errors.name_required'),
            'target_count.*' => __('amal.editor.errors.target_invalid'),
            'schedule_days.required' => __('amal.editor.errors.days_required'),
            'schedule_days.min' => __('amal.editor.errors.days_required'),
        ])->validate();

        $kind = AmalKind::from($data['kind']);
        $schedule = AmalSchedule::from($data['schedule']);

        return [
            'name' => $data['name'],
            'note' => $data['note'] ?? null,
            'category' => AmalCategory::from($data['category']),
            'kind' => $kind,
            'target_count' => $kind === AmalKind::Counter ? (int) $data['target_count'] : 1,
            'unit' => $kind === AmalKind::Counter ? ($data['unit'] ?? null) : null,
            'schedule' => $schedule,
            'schedule_days' => $schedule === AmalSchedule::Days ? $this->sortedDays($data['schedule_days']) : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    private function move(AmalItem $item, int $step): void
    {
        DB::transaction(function () use ($item, $step): void {
            $siblings = $this->renumber($item->category);
            $index = $siblings->search(fn (AmalItem $sibling): bool => $sibling->id === $item->id);
            $neighbour = $siblings->get($index + $step);

            if ($index === false || $neighbour === null) {
                return;
            }

            AmalItem::whereKey($item->id)->update(['sort_order' => $index + $step]);
            AmalItem::whereKey($neighbour->id)->update(['sort_order' => $index]);
        });
    }

    /**
     * Rewrite the category's order as 0..n-1 and return its items in order.
     *
     * @return Collection<int, AmalItem>
     */
    private function renumber(AmalCategory $category): Collection
    {
        $items = AmalItem::query()
            ->where('category', $category->value)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        $items->each(function (AmalItem $item, int $position): void {
            if ($item->sort_order !== $position) {
                AmalItem::whereKey($item->id)->update(['sort_order' => $position]);
            }
        });

        return $items;
    }

    private function nextPositionIn(AmalCategory $category): int
    {
        return AmalItem::where('category', $category->value)->count();
    }

    /**
     * @param  array<int, mixed>  $days
     * @return list<int>
     */
    private function sortedDays(array $days): array
    {
        $unique = array_unique(array_map('intval', $days));
        sort($unique);

        return array_values($unique);
    }
}
