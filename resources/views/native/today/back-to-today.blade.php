{{-- Params: onDark. --}}
<pressable
    ref="day-today"
    @press="goToToday"
    :press-scale="0.94"
    a11y-label="{{ __('amal.today.back_to_today') }}"
    class="min-h-[40] items-center justify-center rounded-full border border-theme-gold px-4"
>
    <text class="text-sm {{ $onDark ? 'text-theme-gold-light' : 'text-theme-gold-ink' }}">{{ __('amal.today.back_to_today') }}</text>
</pressable>
