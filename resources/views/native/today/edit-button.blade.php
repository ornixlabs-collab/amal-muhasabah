{{-- Copy the day as text, and edit the list. --}}
<row class="w-full gap-3">
    <pressable
        ref="copy-day"
        @press="copyDay"
        :press-scale="0.96"
        a11y-label="{{ __('amal.copy.button') }}"
        class="flex-1 min-h-[52] flex-row items-center justify-center gap-2 rounded-2xl border border-theme-gold"
    >
        <icon name="custom:copy" :size="19" class="text-theme-gold-ink" />
        <text class="text-base font-semibold text-theme-gold-ink">{{ __('amal.copy.button') }}</text>
    </pressable>
    <pressable
        ref="edit-amal-list"
        @press="openEditor"
        :press-scale="0.96"
        a11y-label="{{ __('amal.today.edit_list') }}"
        class="flex-1 min-h-[52] flex-row items-center justify-center gap-2 rounded-2xl border border-theme-gold"
    >
        <icon name="custom:square-pen" :size="19" class="text-theme-gold-ink" />
        <text class="text-base font-semibold text-theme-gold-ink">{{ __('amal.today.edit_list') }}</text>
    </pressable>
</row>
