@use('App\Icons\Android')
@use('App\Icons\Ios')
@use('App\Support\SaveFeedback')
{{-- Save button that turns gold with a tick while the save is confirmed. Params: ref, feedback; optional action, label. --}}
@php($confirming = SaveFeedback::isConfirming($feedback))
<pressable
    ref="{{ $ref }}"
    @press="{{ $action ?? 'save' }}"
    :press-scale="0.97"
    a11y-label="{{ $confirming ? __('app.saved_button') : ($label ?? __('app.save')) }}"
    class="w-full h-[52px] rounded-xl items-center justify-center {{ $confirming ? 'bg-theme-gold-light border border-theme-gold' : 'bg-theme-header' }}"
>
    @if ($confirming)
        <row class="items-center gap-2">
            <icon :ios="Ios::Checkmark" :android="Android::Check" :size="18" class="text-[#0D4A3A]" />
            <text class="text-base font-semibold text-[#0D4A3A]">{{ __('app.saved_button') }}</text>
        </row>
    @else
        <text class="text-base font-semibold text-theme-on-header">{{ ($label ?? __('app.save')) }}</text>
    @endif
</pressable>
