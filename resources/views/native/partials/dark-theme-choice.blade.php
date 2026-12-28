{{--
    Dark mode's colours in Settings: a swatch per look (its page colour with
    a gold dot, as it would be at night), the chosen one framed in gold, and
    a line saying what the chosen look is.
    Params: darkTheme, darkThemes (list of name, page, gold, line).
--}}
<column ref="settings-dark-theme" class="w-full gap-3 px-4 pt-3 pb-4 border-t border-theme-line/60">
    <row class="w-full items-center gap-3">
        @include('native.partials.settings-tile', ['icon' => 'moon-star'])
        <column class="flex-1 gap-[2]">
            <text class="text-base font-medium text-theme-ink">{{ __('settings.dark_theme') }}</text>
            <text ref="dark-theme-hint" class="text-sm text-theme-muted">{{ __('settings.dark_theme_hints.'.$darkTheme) }}</text>
        </column>
    </row>
    <row class="w-full gap-[6]">
        @foreach ($darkThemes as $index => $look)
            @php($chosen = $look['name'] === $darkTheme)
            <pressable
                ref="dark-theme-{{ $look['name'] }}"
                @press="setDarkTheme({{ $index }})"
                :press-scale="0.95"
                a11y-label="{{ __('settings.dark_themes.'.$look['name']) }}{{ $chosen ? ', '.__('amal.today.selected') : '' }}"
                class="flex-1 min-h-[48] items-center gap-[6] rounded-[12] pt-2 pb-[6] {{ $chosen ? 'border border-theme-gold bg-theme-surface-variant' : 'border border-transparent' }}"
            >
                <column class="w-[32] h-[32] rounded-full items-center justify-center bg-[{{ $look['page'] }}] border border-[{{ $look['line'] }}]">
                    <column class="w-[10] h-[10] rounded-full bg-[{{ $look['gold'] }}]" />
                </column>
                <text class="text-xs {{ $chosen ? 'font-medium text-theme-ink' : 'text-theme-muted' }}" :max-lines="1">{{ __('settings.dark_themes.'.$look['name']) }}</text>
            </pressable>
        @endforeach
    </row>
</column>
