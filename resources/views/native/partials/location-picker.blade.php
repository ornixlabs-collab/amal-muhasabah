{{-- District select + GPS button. Data from ChoosesPrayerLocation::locationPicker(). --}}
<text ref="prayer-location-label" class="text-base font-semibold text-theme-ink">{{ $locationLabel }}</text>
<select
    ref="prayer-district"
    :options="$districtOptions"
    value="{{ $districtLabel ?? '' }}"
    label="{{ __('prayer.district') }}"
    @change="setDistrict"
/>
<text class="text-sm text-theme-muted">{{ __('prayer.district_hint') }}</text>
<button
    ref="prayer-gps"
    label="{{ $gpsState === 'waiting' ? __('prayer.gps_waiting') : __('prayer.use_gps') }}"
    variant="secondary"
    @press="useGps"
    class="w-full"
/>
@if ($gpsState === 'failed')
    <text ref="prayer-gps-failed" class="text-sm text-theme-destructive">{{ __('prayer.gps_failed') }}</text>
@elseif ($gpsState === 'saved')
    <text ref="prayer-gps-saved" class="text-sm text-theme-primary">{{ __('prayer.gps_saved') }}</text>
@endif
