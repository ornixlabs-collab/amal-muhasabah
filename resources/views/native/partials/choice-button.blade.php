@use('App\Icons\Android')
@use('App\Icons\Ios')
{{--
    One option of a settings choice: a full-width segment that fills with
    the primary colour and shows a tick when selected.
    Params: ref, action (component method call), label, selected.
--}}
<pressable
    ref="{{ $ref }}"
    @press="{{ $action }}"
    :press-scale="0.96"
    a11y-label="{{ $label }}{{ $selected ? ', '.__('amal.today.selected') : '' }}"
    class="flex-1 min-h-[48] flex-row items-center justify-center gap-2 rounded-lg border {{ $selected ? 'bg-theme-primary border-theme-primary' : 'border-theme-gold' }}"
>
    @if ($selected)
        <icon :ios="Ios::Checkmark" :android="Android::Check" :size="18" class="text-theme-on-primary" />
    @endif
    <text class="text-base font-semibold {{ $selected ? 'text-theme-on-primary' : 'text-theme-gold-ink' }}">{{ $label }}</text>
</pressable>
