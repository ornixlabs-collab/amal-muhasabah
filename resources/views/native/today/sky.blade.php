{{--
    The sky with the time now and the next prayer. On a past day the arc is lit and empty.
    Params: sky (SkyArc), prayer, isToday, greeting.
--}}
@use('App\Support\DateText')
@use('App\Support\Motion')
@use('App\Support\Palette')
<column ref="today-sky" class="relative w-full h-[356]">
    <amal-sky
        :night="$sky->isNight"
        nodes="{{ implode(',', $sky->nodes) }}"
        :at="$sky->at"
        ground="{{ Palette::pair('background') }}"
        :moving="! Motion::reduced()"
        class="absolute top-[0] left-[0] w-full h-[356]"
    />
    <column class="absolute top-[4] left-[0] w-full">
        @include('native.today.date-bar', ['onDark' => true])
    </column>
    <column class="absolute top-[212] left-[0] w-full items-center gap-1">
        @if ($prayer)
            @include('native.today.clock', ['class' => 'text-center text-[34px] leading-tight font-bold text-theme-on-header', 'tone' => 'text-lg text-theme-gold-light', 'align' => 'justify-center'])
            <pressable ref="prayer-card" @press="openPrayerSettings" :press-scale="0.98" a11y-label="{{ $prayer['a11y'] }}" class="items-center">
                <text ref="prayer-next" class="text-center text-lg font-bold text-theme-gold-light">{{ __('prayer.next') }}: {{ __('prayer.names.'.$prayer['next']['name']) }} · {{ DateText::time($prayer['next']['at']) }}</text>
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
