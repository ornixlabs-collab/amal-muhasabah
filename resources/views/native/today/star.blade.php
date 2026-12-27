{{-- Star of light: progress fills a star; tiles open each category in a sheet. --}}
@use('App\Support\BanglaNumber')
@use('App\Support\AmalIcon')
@use('App\Support\DateText')
@use('App\Support\Entrance')
@use('App\Support\TourSpot')
@use('App\Support\Motion')
<column ref="today-header" :opacity="TourSpot::opacity($tour, 'header')" :blur="TourSpot::blur($tour, 'header')" :animate-duration="Motion::ms('tour_focus')" class="w-full pt-2">
    @include('native.partials.entrance-poll')
    @include('native.today.date-bar', ['onDark' => false])
    <column class="w-full items-center pt-1">
        @include('native.today.week-dots', ['onDark' => false])
    </column>
</column>
<column ref="enter-star" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
    <row class="w-full items-center gap-4">
        <column
            ref="progress-star"
            a11y-label="{{ __('amal.today.progress_a11y', ['done' => BanglaNumber::digits($progress->done), 'total' => BanglaNumber::digits($progress->total)]) }}"
            class="relative w-[168] h-[168]"
        >
            <amal-star :value="$progress->ratio()" :moving="! Motion::reduced()" class="absolute top-[0] left-[0] w-[168] h-[168]" />
            <column class="absolute top-[0] left-[0] w-[168] h-[168] items-center justify-center">
                <text ref="progress-percent" class="text-4xl font-bold text-[#FFFDF7]">{{ BanglaNumber::percent($progress->ratio()) }}</text>
                <text class="text-base font-semibold text-[#FFFDF7]">{{ BanglaNumber::fraction($progress->done, $progress->total) }}</text>
            </column>
        </column>
        @if ($prayer)
            <column class="flex-1 items-start gap-1">
            @include('native.today.clock', ['class' => 'text-[28px] leading-tight font-bold text-theme-primary', 'tone' => 'text-[15px] text-theme-gold-ink'])
            <pressable ref="prayer-card" @press="openPrayerSettings" :press-scale="0.97" a11y-label="{{ $prayer['a11y'] }}" class="w-full gap-[2]">
                <row class="items-center gap-2">
                    <icon name="{{ AmalIcon::forPrayer($prayer['next_icon']) }}" :size="18" class="text-theme-gold-ink" />
                    <text class="text-sm text-theme-muted">{{ __('prayer.next') }}</text>
                </row>
                <text ref="prayer-next" class="text-lg font-bold text-theme-primary">{{ $prayer['next_label'] }} · {{ DateText::time($prayer['next']['at']) }}</text>
                <text ref="prayer-countdown" class="text-sm font-semibold text-theme-gold-ink">{{ $prayer['countdown'] }}</text>
            </pressable>
            </column>
        @else
            <column class="flex-1 gap-2 items-start">
                <text class="text-base font-semibold text-theme-primary">{{ __('amal.today.past_day') }}</text>
                @include('native.today.back-to-today', ['onDark' => false])
            </column>
        @endif
    </row>
</column>
<column ref="enter-prayer" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(1)" animate-easing="ease-out">
    @include('native.today.salah-card', ['titled' => false])
</column>
@php($tiles = $otherGroups)
@foreach (array_chunk($tiles, 2) as $pair)
<column ref="enter-tiles-{{ $loop->index }}" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms($loop->index + 2)" animate-easing="ease-out">
    <row class="w-full gap-3">
        @foreach ($pair as $group)
            @include('native.today.category-tile', ['group' => $group])
        @endforeach
        @if (count($pair) === 1)
            @if ($tasbih)
                @include('native.today.tasbih-tile')
            @else
                <column class="flex-1" />
            @endif
        @endif
    </row>
</column>
@endforeach
@if ($tasbih && count($tiles) % 2 === 0)
<column ref="enter-2" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(4)" animate-easing="ease-out">
    <row class="w-full">
        @include('native.today.tasbih-tile')
    </row>
</column>
@endif
@if ($progress->total === 0)
<column ref="enter-empty" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(2)" animate-easing="ease-out">
    <column ref="today-empty" class="w-full rounded-2xl bg-theme-surface border border-theme-line p-4">
        <text class="text-sm text-theme-muted">{{ __('amal.today.nothing_due') }}</text>
    </column>
</column>
@endif
<column ref="enter-edit" class="w-full px-4 pt-3 pb-4" :opacity="TourSpot::opacity($tour, 'copy', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'copy')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(5)" animate-easing="ease-out">
    @include('native.today.edit-button')
</column>
