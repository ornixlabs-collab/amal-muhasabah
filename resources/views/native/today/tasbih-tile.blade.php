{{-- The quick tasbih as a tile of the star look. Params: tasbih. --}}
@use('App\Support\BanglaNumber')
<pressable
    ref="tasbih-tap"
    @press="tapTasbih"
    :press-scale="0.96"
    a11y-label="{{ $tasbih->item->name }}, {{ BanglaNumber::fraction($tasbih->count(), $tasbih->item->target_count) }} {{ $tasbih->item->unit }}"
    a11y-hint="{{ __('amal.today.tap_to_count') }}"
    class="flex-1 h-[84] flex-row items-center gap-3 rounded-2xl bg-[#0D4A3A] dark:bg-[#072C23] px-4"
>
    <icon name="custom:fingerprint" :size="34" class="text-theme-gold-light" />
    <column class="flex-1">
        <text ref="tasbih-count" class="text-2xl font-bold text-theme-on-header">{{ BanglaNumber::digits($tasbih->count()) }}</text>
        <text class="text-xs text-theme-on-header">{{ $tasbih->item->name }}</text>
    </column>
</pressable>
