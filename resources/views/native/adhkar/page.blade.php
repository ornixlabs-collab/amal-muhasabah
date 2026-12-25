{{-- One dhikr, a page of the swipeable reader. Params: dhikr, index, total, set, count, items, counts. --}}
@use('App\Support\Adhkar')
@use('App\Support\BanglaNumber')
@use('App\Support\Motion')
@use('App\Icons\Android')
@use('App\Icons\Ios')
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
            <row class="w-full items-center justify-center gap-4">
                <pressable ref="adhkar-reset-{{ $dhikr['key'] }}" @press="resetOne" :press-scale="0.9" a11y-label="{{ __('adhkar.reset') }}" class="w-[48] h-[48] items-center justify-center rounded-full border border-theme-line">
                    <icon :ios="Ios::ArrowCounterclockwise" :android="Android::Replay" :size="22" class="text-theme-muted" />
                </pressable>
                <pressable
                    ref="adhkar-count-{{ $dhikr['key'] }}"
                    native:key="adhkar-count-{{ $set }}-{{ $dhikr['key'] }}"
                    @press="count"
                    :press-scale="0.96"
                    a11y-label="{{ $dhikr['count'] === 1 ? __('adhkar.read') : BanglaNumber::fraction($count, $dhikr['count']) }}"
                    a11y-hint="{{ __('adhkar.tap_hint') }}"
                    class="w-[160] h-[160] items-center justify-center"
                >
                    <amal-counter
                        native:key="adhkar-counter-{{ $set }}-{{ $dhikr['key'] }}"
                        :count="$count"
                        :target="$dhikr['count']"
                        label="{{ $dhikr['count'] === 1 ? __('adhkar.read') : BanglaNumber::digits($count) }}"
                        gold="#F7DFA0|#F7DFA0"
                        deep="#C9A14E|#C9A14E"
                        ink="#2A1E05|#2A1E05"
                        :moving="! Motion::reduced()"
                        class="w-[160] h-[160]"
                    />
                </pressable>
                <pressable ref="adhkar-next-{{ $dhikr['key'] }}" @press="turnTo({{ $index + 1 < $total ? $index + 1 : $index }})" :press-scale="0.9" a11y-label="{{ __('adhkar.next') }}" class="w-[48] h-[48] items-center justify-center rounded-full border border-theme-line">
                    <icon name="custom:chevron-right" :size="22" class="text-theme-muted" />
                </pressable>
            </row>
            <row class="items-center gap-[5] pt-2" a11y-label="{{ __('adhkar.swipe') }}">
                @foreach ($items as $i => $other)
                    @if ($i === $index)
                        <column class="w-[18] h-[6] rounded-full bg-theme-gold" />
                    @elseif (($counts[$other['key']] ?? 0) >= $other['count'])
                        <column class="w-[6] h-[6] rounded-full bg-theme-gold/40" />
                    @else
                        <column class="w-[6] h-[6] rounded-full bg-theme-line" />
                    @endif
                @endforeach
            </row>
        </column>
    </column>
</scroll-view>
