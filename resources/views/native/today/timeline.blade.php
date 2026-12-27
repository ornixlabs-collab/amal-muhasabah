{{-- Through the day: what is left, then every amal under its prayer. --}}
@use('App\Support\AmalIcon')
@use('App\Support\BanglaNumber')
@use('App\Support\DateText')
@use('App\Support\Entrance')
@use('App\Support\TourSpot')
@use('App\Support\Motion')
@use('App\Support\Palette')
<column ref="today-header" :opacity="TourSpot::opacity($tour, 'header')" :blur="TourSpot::blur($tour, 'header')" :animate-duration="Motion::ms('tour_focus')" class="w-full bg-theme-header rounded-b-[28] pt-2 pb-5">
    @include('native.partials.entrance-poll')
    @include('native.today.date-bar', ['onDark' => true])
    <row class="w-full items-center justify-between px-5 pt-3">
        <column class="flex-1 items-start gap-1">
            @php($left = $progress->total - $progress->done)
            @php($leftText = $left === 0 && $progress->total > 0 ? __('amal.today.all_done') : __('amal.today.left_count', ['n' => BanglaNumber::digits($left)]))
            @if ($prayer)
                @include('native.today.clock', ['class' => 'text-[34px] leading-tight font-bold text-theme-on-header', 'tone' => 'text-lg text-theme-gold-light'])
                <pressable ref="prayer-card" @press="openPrayerSettings" :press-scale="0.98" a11y-label="{{ $prayer['a11y'] }}" class="w-full">
                    <row class="items-center gap-2">
                        <icon name="{{ AmalIcon::forPrayer($prayer['next_icon']) }}" :size="20" class="text-theme-gold-light" />
                        <text ref="prayer-next" class="text-lg font-bold text-theme-gold-light">{{ $prayer['next_label'] }} · {{ DateText::time($prayer['next']['at']) }}</text>
                    </row>
                    <text ref="prayer-countdown" class="text-sm text-theme-on-header">{{ $prayer['countdown'] }}</text>
                </pressable>
                <text class="text-sm text-theme-on-header">{{ __('amal.today.left') }}: {{ $leftText }}</text>
            @else
                <text class="text-sm text-theme-gold-light">{{ __('amal.today.left_past') }}</text>
                <text class="text-3xl font-bold text-theme-on-header">{{ $leftText }}</text>
            @endif
        </column>
        <column
            ref="progress-ring"
            a11y-label="{{ __('amal.today.progress_a11y', ['done' => BanglaNumber::digits($progress->done), 'total' => BanglaNumber::digits($progress->total)]) }}"
            class="relative w-[92] h-[92]"
        >
            <amal-ring :value="$progress->ratio()" :stroke="8" color="#E3CF98|#E3CF98" track="#2B6A57|#1D5847" :moving="! Motion::reduced()" class="absolute top-[0] left-[0] w-[92] h-[92]" />
            <column class="absolute top-[0] left-[0] w-[92] h-[92] items-center justify-center">
                <text ref="progress-percent" class="text-xl font-bold text-theme-on-header">{{ BanglaNumber::percent($progress->ratio()) }}</text>
                <text class="text-xs text-theme-on-header">{{ BanglaNumber::fraction($progress->done, $progress->total) }}</text>
            </column>
        </column>
    </row>
    <column class="w-full items-center pt-3">
        @include('native.today.week-dots', ['onDark' => true])
    </column>
</column>
@if ($progress->total === 0)
<column ref="enter-empty" class="w-full px-4 pt-4" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
    <column ref="today-empty" class="w-full rounded-2xl bg-theme-surface border border-theme-line p-4">
        <text class="text-sm text-theme-muted">{{ __('amal.today.nothing_due') }}</text>
    </column>
</column>
@else
@foreach ($blocks as $block)
<column ref="enter-block-{{ $loop->index }}" class="w-full px-4 {{ $loop->first ? 'pt-5' : '' }}" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms($loop->index)" animate-easing="ease-out">
    @include('native.today.day-block', ['block' => $block])
</column>
@endforeach
@endif
<column ref="enter-edit" class="w-full px-4 pt-3 pb-4" :opacity="TourSpot::opacity($tour, 'copy', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'copy')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(count($blocks))" animate-easing="ease-out">
    @include('native.today.edit-button')
</column>
