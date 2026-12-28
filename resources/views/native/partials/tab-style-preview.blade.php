{{-- A tiny picture of a bottom bar look, for its choice card. Params: style (classic | pill). --}}
@if ($style === 'pill')
    <row class="w-[200] h-[40] rounded-full bg-theme-header items-center justify-between px-3">
        @foreach ([1, 2, 3, 4] as $dot)
            <column class="w-[8] h-[8] rounded-full bg-theme-on-header/50" />
        @endforeach
        <column class="w-[46] h-[24] rounded-full bg-theme-gold" />
    </row>
@else
    <column class="w-[220] h-[52] justify-end">
        <row class="w-full h-[40] bg-theme-header items-center justify-around border-t border-theme-gold/40">
            <column class="w-[10] h-[10] rounded-full bg-theme-gold" />
            @foreach ([1, 2, 3, 4] as $dot)
                <column class="w-[8] h-[8] rounded-full bg-theme-on-header/50" />
            @endforeach
        </row>
    </column>
@endif
