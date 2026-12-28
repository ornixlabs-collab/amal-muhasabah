{{--
    A settings row with a segmented switch under its name, for two or three
    short options. Params: ref, icon, title, hint (optional), first,
    options (list of ref, action, label, selected).
--}}
<column ref="{{ $ref }}" class="w-full gap-3 px-4 pt-3 pb-4 {{ ($first ?? false) ? '' : 'border-t border-theme-line/60' }}">
    <row class="w-full items-center gap-3">
        @include('native.partials.settings-tile', ['icon' => $icon])
        <column class="flex-1 gap-[2]">
            <text class="text-base font-medium text-theme-ink">{{ $title }}</text>
            @if (($hint ?? '') !== '')
                <text class="text-sm text-theme-muted">{{ $hint }}</text>
            @endif
        </column>
    </row>
    <row class="w-full rounded-[12] bg-theme-surface-variant p-[3] gap-[3]">
        @foreach ($options as $option)
            <pressable
                ref="{{ $option['ref'] }}"
                @press="{{ $option['action'] }}"
                :press-scale="0.97"
                a11y-label="{{ $option['label'] }}{{ $option['selected'] ? ', '.__('amal.today.selected') : '' }}"
                class="flex-1 min-h-[44] items-center justify-center rounded-[9] px-1 {{ $option['selected'] ? 'bg-theme-primary' : '' }}"
            >
                <text class="text-sm font-medium {{ $option['selected'] ? 'text-theme-on-primary' : 'text-theme-muted' }}" :max-lines="1">{{ $option['label'] }}</text>
            </pressable>
        @endforeach
    </row>
</column>
