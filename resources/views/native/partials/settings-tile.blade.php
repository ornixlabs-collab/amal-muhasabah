{{-- The small rounded square that holds a settings row's icon. Params: icon, danger (optional). --}}
<column class="w-[32] h-[32] rounded-[10] items-center justify-center {{ ($danger ?? false) ? 'border border-theme-line' : 'bg-theme-surface-variant' }}">
    <icon name="custom:{{ $icon }}" :size="18" class="{{ ($danger ?? false) ? 'text-theme-destructive' : 'text-theme-gold-ink' }}" />
</column>
