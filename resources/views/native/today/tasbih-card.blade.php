{{-- Params: counters, tasbih, tasbihId. --}}
@use('App\Support\AmalIcon')
@use('App\Support\BanglaNumber')
@use('App\Support\Motion')
@use('App\Support\Palette')
<row ref="tasbih-card" class="w-full items-center gap-3 rounded-2xl bg-theme-surface border border-theme-line p-4">
    <column class="flex-1 items-start gap-2">
        <text class="text-lg font-bold text-theme-primary">{{ __('amal.today.quick_tasbih') }}</text>
        @foreach ($counters as $counter)
            @php($selected = $counter->item->id === $tasbihId)
            <pressable
                ref="tasbih-select-{{ $counter->item->id }}"
                @press="selectTasbih({{ $counter->item->id }})"
                :press-scale="0.95"
                a11y-label="{{ $counter->item->name }}{{ $selected ? ', '.__('amal.today.selected') : '' }}"
                class="min-h-[44] flex-row items-center gap-2 rounded-full px-4 border {{ $selected ? 'bg-theme-primary border-theme-primary' : 'border-theme-line' }}"
            >
                <icon name="{{ AmalIcon::forItem($counter->item) }}" :size="18" class="{{ $selected ? 'text-theme-on-primary' : 'text-theme-ink' }}" />
                <text class="text-sm font-semibold {{ $selected ? 'text-theme-on-primary' : 'text-theme-ink' }}">{{ $counter->item->name }}</text>
            </pressable>
        @endforeach
    </column>

    <pressable
        ref="tasbih-tap"
        @press="tapTasbih"
        :press-scale="0.94"
        a11y-label="{{ $tasbih->item->name }}, {{ BanglaNumber::fraction($tasbih->count(), $tasbih->item->target_count) }} {{ $tasbih->item->unit }}"
        a11y-hint="{{ __('amal.today.tap_to_count') }}"
        class="relative w-[128] h-[128] rounded-full"
    >
        <amal-ring
            :value="$tasbih->counterRatio()"
            :stroke="7"
            color="{{ Palette::pair('gold') }}"
            track="{{ Palette::pair('line') }}"
            fill="{{ \App\Support\Palette::pair('header') }}"
            :moving="! Motion::reduced()"
            class="absolute top-[0] left-[0] w-[128] h-[128]"
        />
        <column class="absolute top-[0] left-[0] w-[128] h-[128] items-center justify-center">
            <text ref="tasbih-count" class="text-3xl font-bold text-theme-on-header">{{ BanglaNumber::digits($tasbih->count()) }}</text>
            <text class="text-xs text-theme-on-header">/{{ BanglaNumber::digits($tasbih->item->target_count) }} {{ $tasbih->item->unit }}</text>
        </column>
    </pressable>
</row>
