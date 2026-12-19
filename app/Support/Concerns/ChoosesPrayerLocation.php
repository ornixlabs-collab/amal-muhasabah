<?php

namespace App\Support\Concerns;

use Amal\Device\Events\LocationFailed;
use Amal\Device\Events\LocationFound;
use Amal\Device\Facades\Device as AmalDevice;
use App\Services\ReminderScheduler;
use App\Support\Prayer\PrayerLocation;
use Native\Mobile\Attributes\On;

/**
 * District picker plus a one-shot GPS fix, shared by prayer settings and
 * the welcome screen (view: partials.location-picker).
 */
trait ChoosesPrayerLocation
{
    /** '' | waiting | failed | saved */
    public string $gpsState = '';

    public function useGps(): void
    {
        $this->gpsState = AmalDevice::locate() ? 'waiting' : 'failed';
    }

    #[On(LocationFound::class)]
    public function locationFound(float $latitude, float $longitude): void
    {
        PrayerLocation::setCoordinates($latitude, $longitude);
        $this->gpsState = 'saved';
        app(ReminderScheduler::class)->sync();
    }

    #[On(LocationFailed::class)]
    public function locationFailed(string $reason = 'none'): void
    {
        $this->gpsState = 'failed';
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
     * @return array{gpsState: string, locationLabel: string, districtOptions: list<string>, districtLabel: ?string}
     */
    protected function locationPicker(): array
    {
        $location = PrayerLocation::current();

        return [
            'gpsState' => $this->gpsState,
            'locationLabel' => PrayerLocation::label(),
            'districtOptions' => array_map(fn (string $key): string => PrayerLocation::districtName($key), array_keys(config('districts'))),
            'districtLabel' => $location['district'] !== null ? PrayerLocation::districtName($location['district']) : null,
        ];
    }
}
