{{-- District select + GPS button. Data from ChoosesPrayerLocation::locationPicker(). --}}
@use('App\Support\BanglaNumber')
<column class="w-full">
    <text ref="prayer-location-label" class="text-base font-semibold text-theme-ink">{{ $locationLabel }}</text>

    {{-- What GPS found; nothing is saved until the user says yes. --}}
    <bottom-sheet ref="location-confirm" :visible="$confirmingLocation" detents="fit" @dismiss="rejectLocation">
        @if ($found)
            <column class="w-full items-center gap-2 px-6 pb-8 pt-2">
                <column class="w-[64] h-[64] items-center justify-center rounded-full bg-theme-cat-fard-salah-tint">
                    <icon name="custom:map-pin" :size="32" class="text-theme-cat-fard-salah" />
                </column>
                <text class="text-center text-base text-theme-muted">{{ __('prayer.confirm_title') }}</text>
                <text ref="location-found-name" class="text-center text-2xl font-bold text-theme-primary">{{ $found['name'] }}</text>
                @if ($found['address'] !== '')
                    <text ref="location-found-address" class="text-center text-sm text-theme-ink">{{ $found['address'] }}</text>
                @endif
                <text class="text-center text-xs text-theme-muted">{{ $found['coordinates'] }}{{ $found['accuracy'] > 0 ? ' · '.__('prayer.accuracy', ['m' => BanglaNumber::digits($found['accuracy'])]) : '' }}</text>
                <row class="w-full gap-3 pt-3">
                    <button ref="location-reject" label="{{ __('prayer.confirm_no') }}" variant="ghost" @press="rejectLocation" class="flex-1" />
                    <button ref="location-confirm-yes" label="{{ __('prayer.confirm_yes') }}" variant="primary" @press="confirmLocation" class="flex-1" />
                </row>
            </column>
        @endif
    </bottom-sheet>
</column>
<select
    ref="prayer-district"
    :options="$districtOptions"
    value="{{ $districtLabel ?? '' }}"
    label="{{ __('prayer.district') }}"
    @change="setDistrict"
/>
@if ($districtLabel !== null)
    <text class="text-sm text-theme-muted">{{ __('prayer.district_hint') }}</text>
@endif
<button
    ref="prayer-gps"
    label="{{ $gpsState === 'waiting' ? __('prayer.gps_waiting') : __('prayer.use_gps') }}"
    variant="secondary"
    @press="useGps"
    class="w-full"
/>
<text class="text-xs text-theme-muted">{{ __('prayer.gps_hint') }}</text>
@if (in_array($gpsState, ['off', 'denied', 'failed'], true))
    <text ref="prayer-gps-failed" class="text-sm text-theme-destructive">{{ __("prayer.gps_$gpsState") }}</text>
    @if ($gpsState !== 'failed')
        <pressable
            ref="prayer-gps-settings"
            @press="openGpsSettings"
            :press-scale="0.96"
            a11y-label="{{ __('prayer.gps_open_'.$gpsState) }}"
            class="w-full min-h-[48] flex-row items-center justify-center gap-2 rounded-full border border-theme-gold px-4"
        >
            <icon name="custom:map-pin" :size="18" class="text-theme-gold-ink" />
            <text class="text-base font-semibold text-theme-gold-ink">{{ __("prayer.gps_open_$gpsState") }}</text>
        </pressable>
    @endif
@elseif ($gpsState === 'saved')
    <text ref="prayer-gps-saved" class="text-sm text-theme-primary">{{ __('prayer.gps_saved') }}</text>
@endif
