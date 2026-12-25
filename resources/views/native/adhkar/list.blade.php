{{-- One set's list, a page of the morning/evening pager. Params: set, data. --}}
@use('App\Support\Adhkar')
@use('App\Support\BanglaNumber')
@use('App\Support\Palette')
@php
    $times = fn (int $n): string => trans_choice('adhkar.times', $n, ['count' => BanglaNumber::digits($n)]);
    $total = count($data['items']);
@endphp
<scroll-view native:key="adhkar-list-{{ $set }}" class="w-full h-full">
    <column class="w-full p-4 gap-3 safe-area-bottom">
        <row class="w-full items-center gap-3">
            <text class="flex-1 text-sm text-theme-muted">{{ __('adhkar.when.'.$set) }}</text>
            <text ref="adhkar-progress-{{ $set }}" class="text-sm font-semibold text-theme-gold-ink">{{ BanglaNumber::fraction($data['done'], $total) }}</text>
        </row>
        <amal-bars parts="1:{{ round($total ? $data['done'] / $total : 0, 3) }}:{{ Palette::pair('gold') }}:{{ Palette::pair('line') }}" :moving="false" class="w-full h-[5]" />

        @if ($data['finished'])
            <column ref="adhkar-done-{{ $set }}" class="w-full items-center rounded-2xl bg-theme-surface border border-theme-gold p-5 gap-2">
                <column class="w-[64] h-[64] items-center justify-center rounded-full bg-theme-gold-light">
                    <icon name="custom:check" :size="32" class="text-[#1D2A25]" />
                </column>
                <text class="text-lg font-bold text-theme-ink text-center">{{ __('adhkar.done_title.'.$set) }}</text>
                <text class="text-sm text-theme-muted text-center">{{ __('adhkar.done_body') }}</text>
                <pressable ref="adhkar-restart-{{ $set }}" @press="restart" :press-scale="0.97" class="min-h-[44] justify-center px-4">
                    <text class="text-sm font-semibold text-theme-gold-ink">{{ __('adhkar.restart') }}</text>
                </pressable>
            </column>
        @endif

        @foreach ($data['items'] as $index => $dhikr)
            @php($count = $data['counts'][$dhikr['key']] ?? 0)
            @php($complete = $count >= $dhikr['count'])
            <pressable
                ref="adhkar-item-{{ $set }}-{{ $dhikr['key'] }}"
                native:key="adhkar-{{ $set }}-{{ $dhikr['key'] }}"
                @press="openDhikr({{ array_search($set, Adhkar::SETS, true) * 100 + $index }})"
                :press-scale="0.98"
                a11y-label="{{ Adhkar::text($dhikr['key'], 'title', $set) }}, {{ $times($dhikr['count']) }}, {{ $complete ? __('amal.today.state_done') : BanglaNumber::fraction($count, $dhikr['count']) }}"
                class="w-full min-h-[64] flex-row items-center gap-3 rounded-xl bg-theme-surface border border-theme-line p-4"
            >
                <column class="flex-1 gap-1">
                    <text class="text-base font-semibold {{ $complete ? 'text-theme-muted' : 'text-theme-ink' }}">{{ Adhkar::text($dhikr['key'], 'title', $set) }}</text>
                    <text class="text-xs text-theme-muted">{{ $times($dhikr['count']) }} · {{ Adhkar::text($dhikr['key'], 'source', $set) }}</text>
                </column>
                <column class="h-[44] min-w-[44] px-2 items-center justify-center rounded-full border-2 border-theme-gold {{ $complete ? 'bg-theme-gold-light' : '' }}">
                    @if ($complete)
                        <icon name="custom:check" :size="18" class="text-[#1D2A25]" />
                    @else
                        <text class="text-xs font-semibold text-theme-gold-ink">{{ BanglaNumber::fraction($count, $dhikr['count']) }}</text>
                    @endif
                </column>
            </pressable>
        @endforeach
    </column>
</scroll-view>
