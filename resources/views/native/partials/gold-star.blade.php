{{-- Eight-point star: two gold squares, one turned 45°, with a light centre. Params: size; optional centre (bg class). --}}
<stack :width="$size" :height="$size" class="items-center justify-center">
    <rect :width="$size * 0.6" :height="$size * 0.6" class="bg-theme-gold" />
    <rect :width="$size * 0.6" :height="$size * 0.6" rotate="45" class="bg-theme-gold" />
    <circle :size="$size * 0.26" class="{{ $centre ?? 'bg-theme-surface' }}" />
</stack>
