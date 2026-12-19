{{--
    Today's prayer times with the next prayer and a countdown. Redrawn every
    30 seconds so the countdown keeps up; tap to change location or method.
    Params: prayer (see Today::prayerCard()).
--}}
@use('App\Support\DateText')
<pressable
    ref="prayer-card"
    @press="openPrayerSettings"
    :press-scale="0.98"
    a11y-label="{{ $prayer['a11y'] }}"
    class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-3"
>
    <column native:poll="30s" class="w-0 h-0" />
    <row class="w-full items-center">
        <column class="flex-1 gap-[2]">
            <text class="text-xs text-theme-muted">{{ $prayer['current'] ? __('prayer.now', ['name' => __('prayer.names.'.$prayer['current'])]) : __('prayer.next') }}</text>
            <text ref="prayer-next" class="text-lg font-bold text-theme-primary">{{ __('prayer.names.'.$prayer['next']['name']) }} · {{ DateText::time($prayer['next']['at']) }}</text>
        </column>
        <column class="rounded-full bg-theme-gold/15 border border-theme-gold/40 px-3 py-[6]">
            <text ref="prayer-countdown" class="text-sm font-semibold text-theme-gold-ink">{{ $prayer['countdown'] }}</text>
        </column>
    </row>

    <row class="w-full">
        @foreach ($prayer['times'] as $name => $time)
            @php($isNext = $name === $prayer['next']['name'])
            <column
                ref="prayer-time-{{ $name }}"
                class="flex-1 items-center gap-[2] rounded-lg py-2 {{ $isNext ? 'bg-theme-primary/10' : '' }}"
            >
                <text class="text-xs {{ $isNext ? 'font-bold text-theme-primary' : 'text-theme-muted' }}">{{ __('prayer.names.'.$name) }}</text>
                <text class="text-sm {{ $isNext ? 'font-bold text-theme-primary' : 'text-theme-ink' }}">{{ DateText::time($time) }}</text>
            </column>
        @endforeach
    </row>

    <text class="text-xs text-theme-muted">{{ __('prayer.location') }}: {{ $prayer['location'] }}</text>
</pressable>
