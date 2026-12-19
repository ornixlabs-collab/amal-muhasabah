<pressable
    ref="edit-amal-list"
    @press="openEditor"
    :press-scale="0.96"
    a11y-label="{{ __('amal.today.edit_list') }}"
    class="w-full min-h-[52] flex-row items-center justify-center gap-2 rounded-2xl border border-theme-gold"
>
    <icon name="custom:square-pen" :size="19" class="text-theme-gold-ink" />
    <text class="text-base font-semibold text-theme-gold-ink">{{ __('amal.today.edit_list') }}</text>
</pressable>
