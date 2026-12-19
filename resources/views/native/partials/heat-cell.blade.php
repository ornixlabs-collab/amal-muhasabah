@use('App\Support\BanglaNumber')
{{-- One category-week cell. Darker gold = more done. Params: category, index, value (?float). --}}
@php
    $n = BanglaNumber::digits($index + 1);
    $shade = match (true) {
        $value === null => 'border border-theme-line',
        $value < 0.25 => 'bg-theme-gold/15',
        $value < 0.5 => 'bg-theme-gold/35',
        $value < 0.75 => 'bg-theme-gold/60',
        default => 'bg-theme-gold',
    };
    $ink = $value !== null && $value >= 0.5 ? 'text-[#1D2A25]' : 'text-theme-ink';
@endphp
<column
    a11y-label="{{ $value === null ? __('review.heatmap_empty_a11y', ['category' => $category->label(), 'n' => $n]) : __('review.heatmap_cell_a11y', ['category' => $category->label(), 'n' => $n, 'percent' => BanglaNumber::percent($value)]) }}"
    class="flex-1 h-[36] rounded-md items-center justify-center {{ $shade }}"
>
    @if ($value !== null)
        <text class="text-xs {{ $ink }}">{{ BanglaNumber::percent($value) }}</text>
    @endif
</column>
