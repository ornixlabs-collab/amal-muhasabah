{{--
    One row of a settings group: icon, name, an optional line under it, the
    current value at the end, and a chevron. Opens a page or runs an action.
    Params: ref, action, icon, title, sub (optional), value (optional),
    first (no divider above), danger (red, for erasing).
--}}
@php($danger = $danger ?? false)
<pressable ref="{{ $ref }}" @press="{{ $action }}" :press-scale="0.98" a11y-label="{{ $title }}{{ ($value ?? '') !== '' ? ', '.$value : '' }}{{ ($sub ?? '') !== '' ? ', '.$sub : '' }}" class="w-full min-h-[56] flex-row items-center gap-3 px-4 py-2 {{ ($first ?? false) ? '' : 'border-t border-theme-line/60' }}">
    @include('native.partials.settings-tile', ['icon' => $icon, 'danger' => $danger])
    <column class="flex-1 gap-[2]">
        <text class="text-base font-medium {{ $danger ? 'text-theme-destructive' : 'text-theme-ink' }}">{{ $title }}</text>
        @if (($sub ?? '') !== '')
            <text class="text-sm text-theme-muted">{{ $sub }}</text>
        @endif
    </column>
    @if (($value ?? '') !== '')
        <text class="text-sm text-theme-muted">{{ $value }}</text>
    @endif
    <icon name="custom:chevron-right" :size="16" class="text-theme-muted" />
</pressable>
