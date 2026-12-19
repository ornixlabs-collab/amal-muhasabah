<?php

namespace App\Support\Concerns;

use Amal\Device\Events\LocationFailed;
use Amal\Device\Events\LocationFound;
use Amal\Device\Facades\Device as AmalDevice;
use App\Services\ReminderScheduler;
use App\Support\Prayer\PrayerLocation;
use Native\Mobile\Attributes\On;

/**
 * District picker plus a one-shot GPS fix that the user confirms, shared by prayer settings and
 * the welcome screen (view: partials.location-picker).
 */
trait ChoosesPrayerLocation
{
    /** '' | waiting | saved | off (the phone's location is off) | denied (no permission) | failed */
    public string $gpsState = '';

    /**
     * The place GPS found, waiting for the user's yes; kept while the sheet slides away.
     *
     * @var array{lat: float, lng: float, accuracy: float, places: array<string, array{name?: string, address?: string}>}|null
     */
    public ?array $foundLocation = null;

    public bool $confirmingLocation = false;

    public function useGps(): void
    {
        $this->gpsState = AmalDevice::locate() ? 'waiting' : 'failed';
    }

    #[On(LocationFound::class)]
    public function locationFound(float $latitude, float $longitude, float $accuracy = 0, array $places = []): void
    {
        $this->foundLocation = ['lat' => $latitude, 'lng' => $longitude, 'accuracy' => $accuracy, 'places' => $places];
        $this->confirmingLocation = true;
        $this->gpsState = '';
    }

    public function confirmLocation(): void
    {
        if (! $this->confirmingLocation || $this->foundLocation === null) {
            return;
        }

        $this->confirmingLocation = false;
        $names = array_map(fn (array $place): string => (string) ($place['name'] ?? ''), $this->foundLocation['places']);
        PrayerLocation::setCoordinates($this->foundLocation['lat'], $this->foundLocation['lng'], $names);
        $this->gpsState = 'saved';
        app(ReminderScheduler::class)->sync();
    }

    /** The user said no: the location in use stays as it was. */
    public function rejectLocation(): void
    {
        $this->confirmingLocation = false;
    }

    #[On(LocationFailed::class)]
    public function locationFailed(string $reason = 'none'): void
    {
        $this->gpsState = in_array($reason, ['off', 'denied'], true) ? $reason : 'failed';
    }

    /** Take the user to what stands in the way: the location switch or the app's permissions. */
    public function openGpsSettings(): void
    {
        match ($this->gpsState) {
            'off' => AmalDevice::openLocationSettings(),
            'denied' => AmalDevice::openAppSettings(),
            default => null,
        };

        $this->gpsState = '';
    }

    public function setDistrict(string $label): void
    {
        foreach (array_keys(config('districts')) as $key) {
            if (PrayerLocation::districtName($key) === $label) {
                PrayerLocation::setDistrict($key);
                $this->gpsState = '';
                app(ReminderScheduler::class)->sync();

                return;
            }
        }
    }

    /**
     * @return array{gpsState: string, locationLabel: string, found: ?array{name: string, address: string, coordinates: string, accuracy: int}, confirmingLocation: bool, districtOptions: list<string>, districtLabel: ?string}
     */
    protected function locationPicker(): array
    {
        $location = PrayerLocation::current();

        return [
            'gpsState' => $this->gpsState,
            'locationLabel' => PrayerLocation::label(),
            'found' => $this->foundPlace(),
            'confirmingLocation' => $this->confirmingLocation,
            'districtOptions' => array_map(fn (string $key): string => PrayerLocation::districtName($key), array_keys(config('districts'))),
            'districtLabel' => $location['district'] !== null ? PrayerLocation::districtName($location['district']) : null,
        ];
    }

    /**
     * @return array{name: string, address: string, coordinates: string, accuracy: int}|null
     */
    private function foundPlace(): ?array
    {
        if ($this->foundLocation === null) {
            return null;
        }

        ['lat' => $lat, 'lng' => $lng, 'accuracy' => $accuracy, 'places' => $places] = $this->foundLocation;

        return [
            'name' => PrayerLocation::describe($lat, $lng, array_map(fn (array $place): string => (string) ($place['name'] ?? ''), $places)),
            'address' => (string) ($places[app()->getLocale()]['address'] ?? ''),
            'coordinates' => PrayerLocation::coordinates($lat, $lng, 5),
            'accuracy' => (int) round($accuracy),
        ];
    }
}
