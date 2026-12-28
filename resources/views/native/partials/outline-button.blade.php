{{-- A quiet full-width button: a thin outline, an optional icon and its label. Params: ref, action, label, icon (optional). --}}
<pressable ref="{{ $ref }}" @press="{{ $action }}" :press-scale="0.97" a11y-label="{{ $label }}" class="w-full min-h-[48] flex-row items-center justify-center gap-2 rounded-full border border-theme-line px-4">
    @if (isset($icon))
        <icon name="custom:{{ $icon }}" :size="18" class="text-theme-gold-ink" />
    @endif
    <text class="text-base font-medium text-theme-ink">{{ $label }}</text>
</pressable>
