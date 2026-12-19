<?php

namespace App\Models;

use App\Enums\AmalCategory;
use App\Enums\AmalKind;
use App\Enums\AmalSchedule;
use App\Support\AppLocale;
use Carbon\CarbonInterface;
use Database\Factories\AmalItemFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Lang;

/**
 * One amal in the user's list (editable: name, category, kind, schedule).
 *
 * @property int $id
 * @property ?string $key Stable id for seeded items, used by badges and reminders.
 * @property AmalCategory $category
 * @property string $name Shown in the app language for untouched seeded items.
 * @property ?string $note
 * @property ?string $tag Optional extra mark, e.g. "জামাতে" / "In congregation" on fard prayers.
 * @property AmalKind $kind
 * @property int $target_count
 * @property ?string $unit
 * @property AmalSchedule $schedule
 * @property ?list<int> $schedule_days 0 = Sunday … 6 = Saturday.
 * @property int $sort_order
 * @property bool $is_active
 */
class AmalItem extends Model
{
    /** @use HasFactory<AmalItemFactory> */
    use HasFactory;

    protected $fillable = [
        'key',
        'category',
        'name',
        'note',
        'tag',
        'kind',
        'target_count',
        'unit',
        'schedule',
        'schedule_days',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category' => AmalCategory::class,
            'kind' => AmalKind::class,
            'schedule' => AmalSchedule::class,
            'schedule_days' => 'array',
            'target_count' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Text fields a seeded item may leave NULL to follow the app language. */
    private const TRANSLATABLE = ['name', 'note', 'tag', 'unit'];

    protected function name(): Attribute
    {
        return $this->translatable('name', fallback: '');
    }

    protected function note(): Attribute
    {
        return $this->translatable('note');
    }

    protected function tag(): Attribute
    {
        return $this->translatable('tag');
    }

    protected function unit(): Attribute
    {
        return $this->translatable('unit');
    }

    /**
     * Read: stored text, else the seeded default in the app language.
     * Write: text equal to a default in any language is stored as NULL, so
     * saving an untouched seeded item keeps it following the language.
     */
    private function translatable(string $field, ?string $fallback = null): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value ?? $this->defaultText($field) ?? $fallback,
            set: fn (?string $value): ?string => $this->isDefaultText($field, $value) ? null : $value,
        );
    }

    private function defaultText(string $field, ?string $locale = null): ?string
    {
        $key = $this->attributes['key'] ?? null;
        $line = "amal_defaults.{$key}.{$field}";

        if ($key === null || ! Lang::has($line, $locale, false)) {
            return null;
        }

        return __($line, [], $locale);
    }

    private function isDefaultText(string $field, ?string $value): bool
    {
        if ($value === null) {
            return false;
        }

        foreach (AppLocale::SUPPORTED as $locale) {
            if ($this->defaultText($field, $locale) === $value) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return HasMany<DailyLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(DailyLog::class);
    }

    /**
     * Active items ordered as in the journal: by category, then position.
     *
     * @return Collection<int, AmalItem>
     */
    public static function activeInJournalOrder(): Collection
    {
        return static::query()
            ->where('is_active', true)
            ->get()
            ->sortBy([
                fn (AmalItem $a, AmalItem $b): int => $a->category->position() <=> $b->category->position(),
                fn (AmalItem $a, AmalItem $b): int => $a->sort_order <=> $b->sort_order,
                fn (AmalItem $a, AmalItem $b): int => $a->id <=> $b->id,
            ])
            ->values();
    }

    public function isScheduledOn(CarbonInterface $date): bool
    {
        return match ($this->schedule) {
            AmalSchedule::Daily, AmalSchedule::Weekly => true,
            AmalSchedule::Days => in_array($date->dayOfWeek, $this->schedule_days ?? [], true),
        };
    }

    public function isCounter(): bool
    {
        return $this->kind === AmalKind::Counter;
    }

    public function isDoneBy(?DailyLog $log): bool
    {
        if ($log === null) {
            return false;
        }

        return $this->isCounter()
            ? $log->count >= $this->target_count
            : $log->done;
    }
}
