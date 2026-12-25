{{-- One dhikr, a page of the swipeable reader. Params: dhikr, index, total, set, count. --}}
@use('App\Support\Adhkar')
@use('App\Support\BanglaNumber')
@php
    $complete = $count >= $dhikr['count'];
    $times = trans_choice('adhkar.times', $dhikr['count'], ['count' => BanglaNumber::digits($dhikr['count'])]);
    $virtue = Adhkar::text($dhikr['key'], 'virtue', $set);
@endphp
<scroll-view native:key="adhkar-page-{{ $set }}-{{ $dhikr['key'] }}" class="w-full h-full">
    <column class="w-full p-4 gap-4 safe-area-bottom">
        <column ref="adhkar-card-{{ $dhikr['key'] }}" class="w-full rounded-2xl bg-theme-surface border border-theme-line p-4 gap-3">
            <row class="w-full items-center gap-2">
                <text class="flex-1 text-base font-semibold text-theme-ink">{{ Adhkar::text($dhikr['key'], 'title', $set) }}</text>
                <text class="text-xs text-theme-muted">{{ BanglaNumber::fraction($index + 1, $total) }}</text>
            </row>
            <text font="Amiri-Regular" class="w-full text-2xl text-theme-ink text-center leading-loose">{{ $dhikr['arabic'] }}</text>
            <text class="w-full text-base text-theme-ink leading-relaxed">{{ Adhkar::text($dhikr['key'], 'meaning', $set) }}</text>
            @if ($virtue !== '')
                <column class="w-full rounded-xl bg-theme-background p-3">
                    <text class="text-sm text-theme-muted leading-relaxed">{{ $virtue }}</text>
                </column>
            @endif
            <row class="w-full items-center gap-2">
                <text class="flex-1 text-xs text-theme-muted">{{ Adhkar::text($dhikr['key'], 'source', $set) }}</text>
                <text class="text-xs font-semibold text-theme-gold-ink">{{ $times }}</text>
            </row>
        </column>

        <column class="w-full items-center gap-2 pb-2">
            <pressable
                ref="adhkar-count-{{ $dhikr['key'] }}"
                @press="count"
                @longPress="resetOne"
                :press-scale="0.94"
                a11y-label="{{ $dhikr['count'] === 1 ? __('adhkar.read') : BanglaNumber::fraction($count, $dhikr['count']) }}"
                a11y-hint="{{ __('adhkar.tap_hint') }}"
                class="w-[112] h-[112] items-center justify-center rounded-full {{ $complete ? 'bg-theme-primary' : 'bg-theme-gold-light' }}"
            >
                @if ($complete)
                    <icon name="custom:check" :size="40" class="text-theme-on-primary" />
                @elseif ($dhikr['count'] === 1)
                    <text class="text-lg font-bold text-[#1D2A25]">{{ __('adhkar.read') }}</text>
                @else
                    <text class="text-3xl font-bold text-[#1D2A25]">{{ BanglaNumber::digits($count) }}</text>
                @endif
            </pressable>
            <text class="text-xs text-theme-muted">{{ __('adhkar.swipe_hint') }}</text>
        </column>
    </column>
</scroll-view>
