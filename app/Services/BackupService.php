<?php

namespace App\Services;

use App\Exceptions\BackupException;
use App\Support\TodayStyle;
use Carbon\CarbonImmutable;
use Database\Seeders\DefaultAmalSeeder;
use Database\Seeders\DefaultReminderSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use JsonException;

/**
 * Everything the user wrote, as one JSON file: export it, restore it
 * (replacing what is on the phone), or reset to a fresh start.
 */
class BackupService
{
    public const FORMAT = 'amal-muhasabah-backup';

    public const VERSION = 1;

    /** Parents before children, so inserts satisfy foreign keys. */
    public const TABLES = [
        'amal_items',
        'daily_logs',
        'weekly_muhasabahs',
        'goals',
        'monthly_reflections',
        'achievements',
        'milestones',
        'reminders',
        'settings',
    ];

    /** Settings that belong to this phone rather than to the journal. */
    private const DEVICE_SETTINGS = ['tab_style', TodayStyle::SETTING];

    /** Largest backup accepted, in bytes (years of daily logs fit in a few MB). */
    private const MAX_BYTES = 20 * 1024 * 1024;

    /**
     * @return array{format: string, version: int, exported_at: string, tables: array<string, list<array<string, mixed>>>}
     */
    public function export(): array
    {
        $tables = [];

        foreach (self::TABLES as $table) {
            $tables[$table] = DB::table($table)->get()->map(fn (object $row): array => (array) $row)->all();
        }

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exported_at' => CarbonImmutable::instance(Date::now())->toIso8601String(),
            'tables' => $tables,
        ];
    }

    /**
     * Write the export to app storage and return its path and a suggested file name.
     *
     * @return array{path: string, name: string}
     */
    public function writeExport(): array
    {
        $name = 'amal-muhasabah-'.CarbonImmutable::instance(Date::now())->format('Y-m-d').'.json';
        $path = storage_path('app/backups/'.$name);

        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($this->export(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        return ['path' => $path, 'name' => $name];
    }

    /**
     * Replace every table with the backup's rows.
     *
     * @return int rows restored
     *
     * @throws BackupException
     */
    public function restoreFile(string $path): int
    {
        if (! is_file($path) || filesize($path) === 0) {
            throw new BackupException(__('settings.backup.errors.unreadable'));
        }
        if (filesize($path) > self::MAX_BYTES) {
            throw new BackupException(__('settings.backup.errors.too_large'));
        }

        return $this->restore((string) file_get_contents($path));
    }

    /**
     * @throws BackupException
     */
    public function restore(string $json): int
    {
        $tables = $this->validated($json);

        try {
            return $this->replaceAll($tables);
        } catch (QueryException $exception) {
            Log::warning('Backup restore rolled back.', ['error' => $exception->getMessage()]);

            throw new BackupException(__('settings.backup.errors.not_backup'), previous: $exception);
        }
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $tables
     */
    private function replaceAll(array $tables): int
    {
        return DB::transaction(function () use ($tables): int {
            foreach (array_reverse(self::TABLES) as $table) {
                $this->clear($table);
            }

            $count = 0;
            foreach (self::TABLES as $table) {
                $columns = Schema::getColumnListing($table);

                foreach (array_chunk($tables[$table] ?? [], 200) as $chunk) {
                    $rows = array_map(fn (array $row): array => array_intersect_key($row, array_flip($columns)), $chunk);
                    $rows = array_values(array_filter($rows, fn (array $row): bool => $row !== [] && ! ($table === 'settings' && in_array($row['key'] ?? null, self::DEVICE_SETTINGS, true))));
                    DB::table($table)->insert($rows);
                    $count += count($rows);
                }
            }

            return $count;
        });
    }

    /**
     * Back to a fresh install: the default amal and reminders, nothing logged.
     * The language and bottom-bar style stay as they are.
     */
    public function reset(): void
    {
        DB::transaction(function (): void {
            foreach (array_reverse(self::TABLES) as $table) {
                $this->clear($table);
            }

            (new DefaultAmalSeeder)->run();
            (new DefaultReminderSeeder)->run();
        });
    }

    private function clear(string $table): void
    {
        $query = DB::table($table);

        if ($table === 'settings') {
            $query->whereNotIn('key', ['locale', ...self::DEVICE_SETTINGS]);
        }

        $query->delete();
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     *
     * @throws BackupException
     */
    private function validated(string $json): array
    {
        try {
            $data = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new BackupException(__('settings.backup.errors.not_json'));
        }

        if (! is_array($data) || ($data['format'] ?? null) !== self::FORMAT) {
            throw new BackupException(__('settings.backup.errors.not_backup'));
        }
        if (! is_int($data['version'] ?? null) || $data['version'] > self::VERSION) {
            throw new BackupException(__('settings.backup.errors.newer'));
        }
        if (! is_array($data['tables'] ?? null) || ! isset($data['tables']['amal_items'])) {
            throw new BackupException(__('settings.backup.errors.not_backup'));
        }

        $tables = [];
        foreach (self::TABLES as $table) {
            $rows = $data['tables'][$table] ?? [];

            if (! is_array($rows) || ! array_is_list($rows)) {
                throw new BackupException(__('settings.backup.errors.not_backup'));
            }
            foreach ($rows as $row) {
                if (! is_array($row) || array_is_list($row) && $row !== []) {
                    throw new BackupException(__('settings.backup.errors.not_backup'));
                }
                foreach ($row as $value) {
                    if (is_array($value) || is_object($value)) {
                        throw new BackupException(__('settings.backup.errors.not_backup'));
                    }
                }
            }
            $tables[$table] = $rows;
        }

        return $tables;
    }
}
