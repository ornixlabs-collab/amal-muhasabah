@use('App\Support\BanglaNumber')
@use('App\Support\Motion')
@use('App\Support\Palette')
@php($total = count($items))
<column ref="adhkar-reader" class="w-full h-full bg-theme-background">
    <column class="w-full px-4 pt-3 gap-2">
        <row class="w-full items-center gap-3">
            <text class="flex-1 text-sm text-theme-muted">{{ __('adhkar.when.'.$set) }}</text>
            <text ref="adhkar-progress" class="text-sm font-semibold text-theme-gold-ink">{{ __('adhkar.done_count', ['done' => BanglaNumber::fraction($done, $total)]) }}</text>
        </row>
        <amal-bars parts="1:{{ round($total ? $done / $total : 0, 3) }}:{{ Palette::pair('gold') }}:{{ Palette::pair('line') }}" :moving="false" class="w-full h-[5]" />
    </column>
    <amal-glide-pager ref="adhkar-pages" :page="$position" :delay="$settling ? 380 : 0" :moving="! Motion::reduced()" on-page-change="turnTo" class="w-full flex-1">
        @foreach ($items as $index => $dhikr)
            @include('native.adhkar.page', ['dhikr' => $dhikr, 'index' => $index, 'total' => $total, 'set' => $set, 'count' => $counts[$dhikr['key']] ?? 0, 'items' => $items, 'counts' => $counts])
        @endforeach
    </amal-glide-pager>
</column>
