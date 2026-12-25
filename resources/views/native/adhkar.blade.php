@use('App\Support\Adhkar')
@use('App\Support\BanglaNumber')
@php
    $times = fn (int $n): string => trans_choice('adhkar.times', $n, ['count' => BanglaNumber::digits($n)]);
    $total = count($items);
@endphp
<scroll-view ref="adhkar-screen" class="w-full h-full bg-theme-background">
    <column class="w-full p-4 gap-3 safe-area-bottom">
        <row ref="adhkar-sets" class="w-full rounded-full bg-theme-surface border border-theme-line p-1 gap-1">
            @foreach (Adhkar::SETS as $choice)
                <pressable
                    ref="adhkar-set-{{ $choice }}"
                    @press="showSet({{ $loop->index }})"
                    :press-scale="0.97"
                    a11y-label="{{ __('adhkar.sets.'.$choice) }}{{ $choice === $set ? ', '.__('amal.today.state_on') : '' }}"
                    class="flex-1 min-h-[44] items-center justify-center rounded-full {{ $choice === $set ? 'bg-theme-gold-light' : '' }}"
                >
                    <text class="text-sm {{ $choice === $set ? 'text-[#1D2A25] font-semibold' : 'text-theme-muted' }}">{{ __('adhkar.sets.'.$choice) }}</text>
                </pressable>
            @endforeach
        </row>

        <row class="w-full items-center gap-3">
            <text class="flex-1 text-sm text-theme-muted">{{ __('adhkar.when.'.$set) }}</text>
            <text ref="adhkar-progress" class="text-sm font-semibold text-theme-gold-ink">{{ BanglaNumber::fraction($done, $total) }}</text>
        </row>
        <amal-bars parts="1:{{ round($total ? $done / $total : 0, 3) }}:{{ \App\Support\Palette::pair('gold') }}:{{ \App\Support\Palette::pair('line') }}" :moving="false" class="w-full h-[5]" />

        @if ($open !== null)
            @php($count = $counts[$open['key']] ?? 0)
            @php($complete = $count >= $open['count'])
            <column ref="adhkar-card" class="w-full rounded-2xl bg-theme-surface border border-theme-line p-4 gap-3">
                <row class="w-full items-center gap-2">
                    <text class="flex-1 text-base font-semibold text-theme-ink">{{ Adhkar::text($open['key'], 'title', $set) }}</text>
                    <text class="text-xs text-theme-muted">{{ BanglaNumber::fraction($position + 1, $total) }}</text>
                </row>
                <text ref="adhkar-arabic" font="Amiri-Regular" class="w-full text-2xl text-theme-ink text-center leading-loose">{{ $open['arabic'] }}</text>
                <text ref="adhkar-meaning" class="w-full text-base text-theme-ink leading-relaxed">{{ Adhkar::text($open['key'], 'meaning', $set) }}</text>
                @if (Adhkar::text($open['key'], 'virtue', $set) !== '')
                    <column class="w-full rounded-xl bg-theme-background p-3">
                        <text class="text-sm text-theme-muted leading-relaxed">{{ Adhkar::text($open['key'], 'virtue', $set) }}</text>
                    </column>
                @endif
                <row class="w-full items-center gap-2">
                    <text class="flex-1 text-xs text-theme-muted">{{ Adhkar::text($open['key'], 'source', $set) }}</text>
                    <text class="text-xs font-semibold text-theme-gold-ink">{{ $times($open['count']) }}</text>
                </row>
            </column>

            <row class="w-full items-center justify-center gap-6 py-2">
                <pressable ref="adhkar-previous" @press="previous" :press-scale="0.9" a11y-label="{{ __('adhkar.previous') }}" class="w-[48] h-[48] items-center justify-center rounded-full border border-theme-line">
                    <icon name="custom:chevron-left" :size="22" class="text-theme-muted" />
                </pressable>
                <pressable
                    ref="adhkar-count"
                    @press="count"
                    @longPress="resetOne"
                    :press-scale="0.94"
                    a11y-label="{{ $open['count'] === 1 ? __('adhkar.read') : BanglaNumber::fraction($count, $open['count']) }}"
                    a11y-hint="{{ __('adhkar.tap_hint') }}"
                    class="w-[112] h-[112] items-center justify-center rounded-full {{ $complete ? 'bg-theme-primary' : 'bg-theme-gold-light' }}"
                >
                    @if ($complete)
                        <icon name="custom:check" :size="40" class="text-theme-on-primary" />
                    @elseif ($open['count'] === 1)
                        <text class="text-lg font-bold text-[#1D2A25]">{{ __('adhkar.read') }}</text>
                    @else
                        <text class="text-3xl font-bold text-[#1D2A25]">{{ BanglaNumber::digits($count) }}</text>
                    @endif
                </pressable>
                <pressable ref="adhkar-next" @press="next" :press-scale="0.9" a11y-label="{{ __('adhkar.next') }}" class="w-[48] h-[48] items-center justify-center rounded-full border border-theme-line">
                    <icon name="custom:chevron-right" :size="22" class="text-theme-muted" />
                </pressable>
            </row>
            <pressable ref="adhkar-back" @press="closeDhikr" :press-scale="0.97" class="w-full min-h-[44] items-center justify-center">
                <text class="text-sm font-semibold text-theme-gold-ink">{{ __('adhkar.list') }}</text>
            </pressable>
        @else
            @if ($finished)
                <column ref="adhkar-done" class="w-full items-center rounded-2xl bg-theme-surface border border-theme-gold p-5 gap-2">
                    <column class="w-[64] h-[64] items-center justify-center rounded-full bg-theme-gold-light">
                        <icon name="custom:check" :size="32" class="text-[#1D2A25]" />
                    </column>
                    <text class="text-lg font-bold text-theme-ink text-center">{{ __('adhkar.done_title.'.$set) }}</text>
                    <text class="text-sm text-theme-muted text-center">{{ __('adhkar.done_body') }}</text>
                    <pressable ref="adhkar-restart" @press="restart" :press-scale="0.97" class="min-h-[44] justify-center px-4">
                        <text class="text-sm font-semibold text-theme-gold-ink">{{ __('adhkar.restart') }}</text>
                    </pressable>
                </column>
            @endif
            @foreach ($items as $index => $dhikr)
                @php($count = $counts[$dhikr['key']] ?? 0)
                @php($complete = $count >= $dhikr['count'])
                <pressable
                    ref="adhkar-item-{{ $dhikr['key'] }}"
                    native:key="adhkar-{{ $set }}-{{ $dhikr['key'] }}"
                    @press="openDhikr({{ $index }})"
                    :press-scale="0.98"
                    a11y-label="{{ Adhkar::text($dhikr['key'], 'title', $set) }}, {{ $times($dhikr['count']) }}, {{ $complete ? __('amal.today.state_done') : BanglaNumber::fraction($count, $dhikr['count']) }}"
                    class="w-full min-h-[64] flex-row items-center gap-3 rounded-xl bg-theme-surface border border-theme-line p-4"
                >
                    <column class="flex-1 gap-1">
                        <text class="text-base font-semibold {{ $complete ? 'text-theme-muted' : 'text-theme-ink' }}">{{ Adhkar::text($dhikr['key'], 'title', $set) }}</text>
                        <text class="text-xs text-theme-muted">{{ $times($dhikr['count']) }} · {{ Adhkar::text($dhikr['key'], 'source', $set) }}</text>
                    </column>
                    <column class="w-[40] h-[40] items-center justify-center rounded-full border-2 border-theme-gold {{ $complete ? 'bg-theme-gold-light' : '' }}">
                        @if ($complete)
                            <icon name="custom:check" :size="18" class="text-[#1D2A25]" />
                        @else
                            <text class="text-xs font-semibold text-theme-gold-ink">{{ BanglaNumber::fraction($count, $dhikr['count']) }}</text>
                        @endif
                    </column>
                </pressable>
            @endforeach
        @endif
    </column>
</scroll-view>
