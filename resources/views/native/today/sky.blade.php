{{--
    The sky with the next prayer. On a past day the arc is lit and empty.
    Params: sky (SkyArc), prayer, isToday, greeting.
--}}
@use('App\Support\DateText')
@use('App\Support\Motion')
@use('App\Support\Palette')
<column ref="today-sky" class="relative w-full h-[310]">
    <amal-sky
        :night="$sky->isNight"
        nodes="{{ implode(',', $sky->nodes) }}"
        :at="$sky->at"
        ground="{{ Palette::pair('background') }}"
        :moving="! Motion::reduced()"
        class="absolute top-[0] left-[0] w-full h-[310]"
    />
    <column class="absolute top-[4] left-[0] w-full">
        @include('native.today.date-bar', ['onDark' => true])
    </column>
    <column class="absolute top-[166] left-[0] w-full items-center">
        @if ($prayer)
            <pressable ref="prayer-card" @press="openPrayerSettings" :press-scale="0.98" a11y-label="{{ $prayer['a11y'] }}" class="items-center">
                <column native:poll="30s" class="w-0 h-0" />
                <text class="text-sm text-theme-gold-light">{{ __('prayer.next') }}</text>
                <text ref="prayer-next" class="text-[27px] font-bold text-theme-on-header">{{ __('prayer.names.'.$prayer['next']['name']) }} · {{ DateText::time($prayer['next']['at']) }}</text>
                <text ref="prayer-countdown" class="text-sm text-theme-on-header">{{ $prayer['countdown'] }}</text>
            </pressable>
        @else
            <column class="items-center gap-2">
                <text class="text-lg font-semibold text-theme-on-header">{{ __('amal.today.past_day') }}</text>
                @include('native.today.back-to-today', ['onDark' => true])
            </column>
        @endif
    </column>
</column>
