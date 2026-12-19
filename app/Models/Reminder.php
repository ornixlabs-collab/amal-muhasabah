<?php

namespace App\Models;

use App\Enums\ReminderKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $key
 * @property ReminderKind $kind
 * @property ?int $amal_item_id
 * @property bool $enabled
 * @property int $offset_minutes
 * @property ?string $time
 * @property ?string $mode
 * @property int $sort_order
 * @property-read ?AmalItem $amalItem
 */
class Reminder extends Model
{
    public const OFFSETS = [0, 5, 10, 15, 20, 30];

    protected $fillable = ['key', 'kind', 'amal_item_id', 'enabled', 'offset_minutes', 'time', 'mode', 'sort_order'];

    protected function casts(): array
    {
        return [
            'kind' => ReminderKind::class,
            'enabled' => 'boolean',
            'offset_minutes' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AmalItem, $this>
     */
    public function amalItem(): BelongsTo
    {
        return $this->belongsTo(AmalItem::class);
    }

    /** "fajr" for prayer.fajr. */
    public function prayer(): ?string
    {
        return $this->kind === ReminderKind::Prayer ? substr($this->key, strlen('prayer.')) : null;
    }

    public function usesLastThird(): bool
    {
        return $this->kind === ReminderKind::Tahajjud && $this->mode !== 'fixed';
    }

    /**
     * @return array{0: int, 1: int}
     */
    public function clock(): array
    {
        [$hour, $minute] = array_map('intval', explode(':', $this->time ?? '00:00') + [0, 0]);

        return [$hour, $minute];
    }
}
