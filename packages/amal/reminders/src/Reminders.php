<?php

namespace Amal\Reminders;

/**
 * PHP side of the amal/reminders plugin. Off the device (tests, artisan)
 * every call is a harmless no-op with an "everything allowed" status.
 */
class Reminders
{
    /** The adhans that come with the app: for Fajr, and for the other prayers. */
    public const ADHANS = ['prayer', 'fajr'];

    public const SETTINGS = ['notifications', 'exact', 'battery', 'full_screen', 'app'];

    /**
     * Replace every armed reminder with $items.
     *
     * @param  list<array<string, mixed>>  $items  id, at (epoch ms), channel (prayer|reminder|alarm), title, body, route, amal_item_id, date
     * @param  array<string, mixed>  $labels  done, snooze, dismiss button labels; channels: names of the three channels
     */
    public function sync(array $items, array $labels): bool
    {
        $result = $this->call('Reminders.Sync', ['items' => $items, 'labels' => $labels]);

        return (bool) ($result['synced'] ?? false);
    }

    /**
     * @return array{notifications: bool, exact: bool, battery: bool, full_screen: bool}
     */
    public function status(): array
    {
        $result = $this->call('Reminders.Status', []);

        return [
            'notifications' => (bool) ($result['notifications'] ?? true),
            'exact' => (bool) ($result['exact'] ?? true),
            'battery' => (bool) ($result['battery'] ?? true),
            'full_screen' => (bool) ($result['full_screen'] ?? true),
        ];
    }

    public function requestPermission(): void
    {
        $this->call('Reminders.RequestPermission', []);
    }

    public function openSettings(string $target): void
    {
        if (in_array($target, self::SETTINGS, true)) {
            $this->call('Reminders.OpenSettings', ['target' => $target]);
        }
    }

    /**
     * Open the alarm page as a silent sample: no sound, no snooze, and its
     * buttons only close it.
     *
     * @param  array{title: string, body: string, detail?: ?string, note?: ?string}  $item
     * @param  array<string, mixed>  $labels  as ReminderScheduler::alarmLabels() gives them
     */
    public function previewAlarm(array $item, array $labels): void
    {
        $this->call('Reminders.PreviewAlarm', ['item' => $item, 'labels' => $labels]);
    }

    /**
     * Play a bundled adhan at media volume, replacing one already playing.
     * AdhanFinished is sent when it ends by itself.
     *
     * @param  string  $adhan  one of self::ADHANS
     */
    public function playAdhan(string $adhan): bool
    {
        if (! in_array($adhan, self::ADHANS, true)) {
            return false;
        }

        $result = $this->call('Reminders.PlayAdhan', ['adhan' => $adhan]);

        return (bool) ($result['playing'] ?? false);
    }

    public function stopAdhan(): void
    {
        $this->call('Reminders.StopAdhan', []);
    }

    /**
     * Done buttons pressed on notifications since the last call.
     *
     * @return list<array{amal_item_id: int, date: string}>
     */
    public function drain(): array
    {
        $result = $this->call('Reminders.Drain', []);
        $done = [];

        foreach ($result['done'] ?? [] as $entry) {
            if (is_array($entry) && isset($entry['amal_item_id'], $entry['date'])) {
                $done[] = ['amal_item_id' => (int) $entry['amal_item_id'], 'date' => (string) $entry['date']];
            }
        }

        return $done;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function call(string $method, array $params): array
    {
        if (! function_exists('nativephp_call')) {
            return [];
        }

        $result = nativephp_call($method, json_encode($params, JSON_UNESCAPED_UNICODE));
        $decoded = is_string($result) ? json_decode($result, true) : null;

        return is_array($decoded) ? ($decoded['data'] ?? $decoded) : [];
    }
}
