@use('App\Icons\Android')
@use('App\Icons\Ios')
{{--
    Plays a sound, and stops it while it plays.
    Params: ref, action (component method call), label, playing.
--}}
<pressable
    ref="{{ $ref }}"
    @press="{{ $action }}"
    :press-scale="0.96"
    a11y-label="{{ $label }}, {{ $playing ? __('reminders.adhan.stop') : __('reminders.adhan.play') }}"
    class="flex-1 min-h-[48] flex-row items-center justify-center gap-2 rounded-lg border {{ $playing ? 'bg-theme-primary border-theme-primary' : 'border-theme-gold' }}"
>
    <icon :ios="$playing ? Ios::StopFill : Ios::PlayFill" :android="$playing ? Android::Stop : Android::PlayArrow" :size="20" class="{{ $playing ? 'text-theme-on-primary' : 'text-theme-gold-ink' }}" />
    <text class="text-sm font-semibold {{ $playing ? 'text-theme-on-primary' : 'text-theme-gold-ink' }}">{{ $label }}</text>
</pressable>
