@use('App\Support\BanglaNumber')
<column ref="tasbih-card" class="w-full items-center gap-3 rounded-xl bg-theme-surface border border-theme-line p-4">
    @include('native.partials.diamond-heading', ['title' => __('amal.today.quick_tasbih')])

    @if (count($counters) > 1)
        <row class="w-full gap-2 justify-center">
            @foreach ($counters as $counter)
                @php($selected = $counter->item->id === $tasbihId)
                <pressable
                    ref="tasbih-select-{{ $counter->item->id }}"
                    @press="selectTasbih({{ $counter->item->id }})"
                    :press-scale="0.94"
                    a11y-label="{{ $counter->item->name }}{{ $selected ? ', '.__('amal.today.selected') : '' }}"
                    class="min-h-[36] justify-center rounded-full px-3 border border-theme-gold {{ $selected ? 'bg-theme-primary' : '' }}"
                >
                    <text class="text-xs {{ $selected ? 'text-theme-on-primary' : 'text-theme-gold-ink' }}">{{ $counter->item->name }}</text>
                </pressable>
            @endforeach
        </row>
    @endif

    <pressable
        ref="tasbih-tap"
        @press="tapTasbih"
        :press-scale="0.92"
        a11y-label="{{ $tasbih->item->name }}, {{ BanglaNumber::fraction($tasbih->count(), $tasbih->item->target_count) }} {{ $tasbih->item->unit }}"
        a11y-hint="{{ __('amal.today.tap_to_count') }}"
        class="w-[132] h-[132] items-center justify-center rounded-full bg-theme-primary border-4 border-theme-gold"
    >
        <text class="text-3xl font-bold text-theme-on-primary">{{ BanglaNumber::digits($tasbih->count()) }}</text>
        <text class="text-xs text-theme-on-primary opacity-80">/{{ BanglaNumber::digits($tasbih->item->target_count) }} {{ $tasbih->item->unit }}</text>
    </pressable>

    <text class="text-xs text-theme-muted">{{ __('amal.today.tap_to_count') }}</text>
</column>
