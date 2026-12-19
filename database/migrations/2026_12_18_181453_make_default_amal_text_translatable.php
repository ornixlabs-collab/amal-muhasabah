<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Installs from before the app had languages stored the Bengali default
 * text of each seeded amal. Clear only text that still equals that default,
 * so it follows the app language; anything the user edited stays as typed.
 */
return new class extends Migration
{
    private const FIELDS = ['name', 'note', 'tag', 'unit'];

    public function up(): void
    {
        $defaults = trans('amal_defaults', [], 'bn');

        if (! is_array($defaults)) {
            return;
        }

        foreach ($defaults as $key => $texts) {
            foreach (self::FIELDS as $field) {
                if (! isset($texts[$field])) {
                    continue;
                }

                DB::table('amal_items')
                    ->where('key', $key)
                    ->where($field, $texts[$field])
                    ->update([$field => null]);
            }
        }
    }

    public function down(): void
    {
        // Nothing to undo: NULL text already reads as the Bengali default in Bengali.
    }
};
