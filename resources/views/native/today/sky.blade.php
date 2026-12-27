{{--
    The sky with the time now and the next prayer. On a past day the arc is lit and empty.
    Params: sky (SkyArc), prayer, isToday, greeting.
--}}
@use('App\Support\DateText')
@use('App\Support\Entrance')
@use('App\Support\Motion')
@use('App\Support\Palette')
@use('App\Support\Prayer\SkyArc')
@php($names = collect(['fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha', 'tahajjud'])->map(fn ($name) => $name.'='.($name === 'dhuhr' && app(\App\Services\JumuahService::class)->prayerName('dhuhr', now()) === 'jumuah' ? __('prayer.names.jumuah') : __('prayer.names.'.$name)))->implode('|'))
<column ref="today-sky" class="relative w-full h-[386]">
    <amal-sky
        :night="$sky->isNight"
        sun="{{ SkyArc::encode($sky->day) }}"
        moon="{{ SkyArc::encode($sky->night) }}"
        :at="$sky->at"
        blocked="{{ $sky->blockedEncoded() }}"
        next="{{ $sky->next ?? '' }}"
        names="{{ $names }}"
        ground="{{ Palette::pair('background') }}"
        :moving="! Motion::reduced()"
        class="absolute top-[0] left-[0] w-full h-[386]"
    />
    <column class="absolute top-[4] left-[0] w-full">
        @include('native.today.date-bar', ['onDark' => true])
    </column>
    <column class="absolute top-[180] left-[0] w-full items-center gap-1" :opacity="Entrance::opacity($entering)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @if ($prayer)
            @include('native.today.clock', ['class' => 'text-center text-[42px] leading-tight font-bold text-theme-on-header', 'tone' => 'text-lg text-theme-gold-light', 'align' => 'justify-center', 'alarm' => true])
            <pressable ref="prayer-card" @press="openPrayerSettings" :press-scale="0.98" a11y-label="{{ $prayer['a11y'] }}" class="items-center">
                <text ref="prayer-next" class="text-center text-[15px] font-semibold text-theme-gold-light">{{ __('prayer.next') }}: {{ $prayer['next_label'] }} · {{ DateText::time($prayer['next']['at']) }}</text>
                @php($prohibited = app(\App\Services\ProhibitedTimeService::class)->at(\Carbon\CarbonImmutable::now()))
                @if ($prohibited !== null)
                    <row ref="today-prohibited" a11y-label="{{ $prohibited->title().', '.$prohibited->detail() }}" class="items-center gap-2 pt-[2]">
                        <column class="w-[7] h-[7] rounded-full {{ $prohibited->isStrict() ? 'bg-[#FF7466]' : 'bg-[#FFB04F]' }}" />
                        <text class="text-[13px] font-semibold text-theme-on-header">{{ ($prohibited->isStrict() ? __('prayer.prohibited.short') : __('prayer.prohibited.nafl')).' · '.__('prayer.prohibited.until', ['time' => DateText::time($prohibited->end)]) }}</text>
                    </row>
                @else
                    <text ref="prayer-countdown" class="text-[13px] text-theme-on-header">{{ $prayer['countdown'] }}</text>
                @endif
            </pressable>
        @else
            <column class="items-center gap-2 pt-[34]">
                <text class="text-lg font-semibold text-theme-on-header">{{ __('amal.today.past_day') }}</text>
                @include('native.today.back-to-today', ['onDark' => true])
            </column>
        @endif
    </column>
    <column class="absolute top-[360] left-[0] w-full items-center">
        @include('native.today.week-dots', ['onDark' => true])
    </column>
</column>
