{{-- One dhikr, a page of the swipeable reader. Params: dhikr, index, total, set, count. --}}
@use('App\Support\Adhkar')
@use('App\Support\BanglaNumber')
@use('App\Support\Motion')
@use('App\Support\Palette')
@php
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
                native:key="adhkar-count-{{ $set }}-{{ $dhikr['key'] }}"
                @press="count"
                @longPress="resetOne"
                :press-scale="0.97"
                a11y-label="{{ $dhikr['count'] === 1 ? __('adhkar.read') : BanglaNumber::fraction($count, $dhikr['count']) }}"
                a11y-hint="{{ __('adhkar.tap_hint') }}"
                class="w-[208] h-[208] items-center justify-center"
            >
                <amal-counter
                    native:key="adhkar-counter-{{ $set }}-{{ $dhikr['key'] }}"
                    :count="$count"
                    :target="$dhikr['count']"
                    label="{{ $dhikr['count'] === 1 ? __('adhkar.read') : BanglaNumber::digits($count) }}"
                    gold="{{ Palette::pair('gold-light') }}"
                    gold_deep="{{ Palette::pair('gold') }}"
                    ink="#1D2A25|#1D2A25"
                    primary="{{ Palette::pair('primary') }}"
                    on_primary="{{ Palette::pair('on-primary') }}"
                    line="{{ Palette::pair('line') }}"
                    :moving="! Motion::reduced()"
                    class="w-[208] h-[208]"
                />
            </pressable>
            <text class="text-xs text-theme-muted">{{ __('adhkar.swipe_hint') }}</text>
        </column>
    </column>
</scroll-view>
