{{-- An icon on its category's tint; the colours swap when filled. Params: icon, color, filled. --}}
<column class="w-[42] h-[42] items-center justify-center rounded-[13] {{ $filled ? 'bg-theme-'.$color : 'bg-theme-'.$color.'-tint' }}">
    <icon name="{{ $icon }}" :size="22" class="{{ $filled ? 'text-theme-surface' : 'text-theme-'.$color }}" />
</column>
