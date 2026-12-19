{{--
    The day on show with arrows to move between days. On today the right
    side opens the prayer settings, as there is no next day.
    Params: onDark, greeting, dateLine, hijriLine, location, isToday.
--}}
@php($quiet = $onDark ? 'text-theme-gold-light' : 'text-theme-gold-ink')
<row class="w-full items-center justify-between px-2">
    <pressable
        ref="day-previous"
        @press="previousDay"
        :press-scale="0.88"
        a11y-label="{{ __('amal.today.previous_day') }}"
        class="w-[48] h-[48] items-center justify-center rounded-full"
    >
        <icon name="custom:chevron-left" :size="24" class="{{ $quiet }}" />
    </pressable>

    <column class="flex-1 items-center">
        <text ref="today-greeting" class="text-center text-xs {{ $quiet }}">{{ $greeting }}</text>
        <text ref="today-date" class="text-center text-base font-semibold {{ $onDark ? 'text-theme-on-header' : 'text-theme-primary' }}">{{ $dateLine }}</text>
        <text ref="today-hijri" :max-lines="1" class="text-center text-xs {{ $quiet }}">{{ $hijriLine }} · {{ $location }}</text>
    </column>

    @if ($isToday)
        <pressable
            ref="open-prayer-settings"
            @press="openPrayerSettings"
            :press-scale="0.88"
            a11y-label="{{ __('prayer.settings_title') }}"
            class="w-[48] h-[48] items-center justify-center rounded-full"
        >
            <icon name="custom:map-pin" :size="22" class="{{ $quiet }}" />
        </pressable>
    @else
        <pressable
            ref="day-next"
            @press="nextDay"
            :press-scale="0.88"
            a11y-label="{{ __('amal.today.next_day') }}"
            class="w-[48] h-[48] items-center justify-center rounded-full"
        >
            <icon name="custom:chevron-right" :size="24" class="{{ $quiet }}" />
        </pressable>
    @endif
</row>
@if (! $isToday && $style === \App\Support\TodayStyle::TIMELINE)
    <row class="w-full justify-center pt-1">
        @include('native.today.back-to-today', ['onDark' => true])
    </row>
@endif
