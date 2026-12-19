<?php

namespace App\Models;

use Database\Factories\DailyLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What happened to one amal on one date. `date` is kept as a plain
 * Y-m-d string so lookups by day are exact and timezone-free.
 *
 * @property int $id
 * @property string $date
 * @property int $amal_item_id
 * @property bool $done
 * @property int $count
 * @property bool $tagged
 */
class DailyLog extends Model
{
    /** @use HasFactory<DailyLogFactory> */
    use HasFactory;

    protected $fillable = ['date', 'amal_item_id', 'done', 'count', 'tagged'];

    protected $attributes = [
        'done' => false,
        'count' => 0,
        'tagged' => false,
    ];

    protected function casts(): array
    {
        return [
            'done' => 'boolean',
            'count' => 'integer',
            'tagged' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<AmalItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(AmalItem::class, 'amal_item_id');
    }
}
