{{-- Credits (Credits component). Params: lines (list of ref, text). --}}
<scroll-view ref="credits" class="w-full h-full bg-theme-background">
    <column class="w-full px-4 pt-2 pb-6 gap-3">
        <column class="w-full rounded-[18] bg-theme-surface border border-theme-line/60 overflow-hidden">
            @foreach ($lines as $index => $line)
                <text ref="{{ $line['ref'] }}" class="w-full px-4 py-3 text-sm text-theme-ink {{ $index === 0 ? '' : 'border-t border-theme-line/60' }}">{{ $line['text'] }}</text>
            @endforeach
        </column>
        <row class="w-full items-center gap-3 px-1 pt-2">
            <image src="images/ornix-labs.png" alt="{{ __('settings.about.maker_logo') }}" fit="contain" class="w-[40] h-[40]" />
            <column class="flex-1 gap-[2]">
                <text class="text-base font-medium text-theme-ink">{{ __('settings.about.made_by') }}</text>
                <text class="text-sm text-theme-muted">{{ __('settings.about.maker_tagline') }}</text>
            </column>
        </row>
    </column>
</scroll-view>
