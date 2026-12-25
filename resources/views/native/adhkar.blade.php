@use('App\Support\Adhkar')
@use('App\Support\BanglaNumber')
@use('App\Support\Palette')
@php($total = count($current['items']))
<column ref="adhkar-screen" class="w-full h-full bg-theme-background">
    @if ($reading)
        <column class="w-full px-4 pt-3 gap-2">
            <row class="w-full items-center gap-3">
                <pressable ref="adhkar-back" @press="closeDhikr" :press-scale="0.95" a11y-label="{{ __('adhkar.list') }}" class="min-h-[44] flex-row items-center gap-1 pr-2">
                    <icon name="custom:chevron-left" :size="20" class="text-theme-gold-ink" />
                    <text class="text-sm font-semibold text-theme-gold-ink">{{ __('adhkar.list') }}</text>
                </pressable>
                <text class="flex-1 text-sm text-theme-muted text-center">{{ __('adhkar.sets.'.$set) }}</text>
                <text ref="adhkar-progress" class="text-sm font-semibold text-theme-gold-ink">{{ BanglaNumber::fraction($current['done'], $total) }}</text>
            </row>
            <amal-bars parts="1:{{ round($total ? $current['done'] / $total : 0, 3) }}:{{ Palette::pair('gold') }}:{{ Palette::pair('line') }}" :moving="false" class="w-full h-[5]" />
        </column>
        <pager ref="adhkar-pages" horizontal :page="$position" on-page-change="openDhikr" report-on-settle class="w-full flex-1">
            @foreach ($current['items'] as $index => $dhikr)
                @include('native.adhkar.page', ['dhikr' => $dhikr, 'index' => $index, 'total' => $total, 'set' => $set, 'count' => $current['counts'][$dhikr['key']] ?? 0])
            @endforeach
        </pager>
    @else
        <pager
            ref="adhkar-sets"
            horizontal
            :tabs="array_map(fn (string $choice): string => __('adhkar.sets.'.$choice), Adhkar::SETS)"
            :page="$setIndex"
            on-page-change="showSet"
            report-on-settle
            tab-indicator-style="pill"
            tab-indicator-color="theme-gold-light"
            tab-active-color="#1D2A25"
            tab-color="theme-muted"
            tab-track-color="theme-surface"
            tab-track-border-color="theme-line"
            tab-divider-color="transparent"
            class="w-full h-full pt-2"
        >
            @foreach (Adhkar::SETS as $choice)
                @include('native.adhkar.list', ['set' => $choice, 'data' => $sets[$choice]])
            @endforeach
        </pager>
    @endif
</column>
