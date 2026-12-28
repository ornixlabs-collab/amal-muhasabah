{{--
    Dark mode's colours in Settings: a swatch per look (its page colour with
    a gold dot, as it would be at night), the chosen one ringed in gold, and
    a line saying what the chosen look is.
    Params: darkTheme, darkThemes (list of name, page, gold, line).
--}}
<column ref="settings-dark-theme" class="w-full gap-3 pt-1">
    <text class="text-sm font-semibold text-theme-ink">{{ __('settings.dark_theme') }}</text>
    <row class="w-full gap-2">
        @foreach ($darkThemes as $index => $look)
            @php($chosen = $look['name'] === $darkTheme)
            <pressable
                ref="dark-theme-{{ $look['name'] }}"
                @press="setDarkTheme({{ $index }})"
                :press-scale="0.94"
                a11y-label="{{ __('settings.dark_themes.'.$look['name']) }}{{ $chosen ? ', '.__('amal.today.selected') : '' }}"
                class="flex-1 min-h-[48] items-center gap-2"
            >
                <column class="w-[48] h-[48] rounded-full items-center justify-center bg-[{{ $look['page'] }}] {{ $chosen ? 'border-2 border-theme-gold' : 'border border-[' . $look['line'] . ']' }}">
                    <column class="w-[14] h-[14] rounded-full bg-[{{ $look['gold'] }}]" />
                </column>
                <text class="text-sm {{ $chosen ? 'font-semibold text-theme-gold-ink' : 'text-theme-muted' }}">{{ __('settings.dark_themes.'.$look['name']) }}</text>
            </pressable>
        @endforeach
    </row>
    <text ref="dark-theme-hint" class="text-xs text-theme-muted">{{ __('settings.dark_theme_hints.'.$darkTheme) }}</text>
</column>
