{{--
    The Hijri date with that night's moon between gold hairlines and stars.
    Params: hijri (HijriDate), onDark.
--}}
@use('App\Support\Motion')
@use('App\Support\Palette')
<column ref="hijri-badge" a11y-label="{{ $hijri->label() }}, {{ $hijri->moonNight() }}" class="items-center">
    <amal-moon
        :day="$hijri->day"
        lit="{{ $onDark ? '#F6E9C4|#F6E9C4' : '#A67C22|#F6E9C4' }}"
        dark="{{ $onDark ? '#24484A|#24484A' : '#DED6C0|#24484A' }}"
        gold="{{ $onDark ? '#E3CF98|#E3CF98' : Palette::pair('gold') }}"
        :moving="! Motion::reduced()"
        class="w-[200] h-[30]"
    />
    <text ref="today-hijri" class="text-center text-lg font-bold leading-tight {{ $onDark ? 'text-theme-on-header' : 'text-theme-primary' }}">{{ $hijri->short() }}</text>
    <text class="text-center text-xs {{ $onDark ? 'text-theme-gold-light' : 'text-theme-gold-ink' }}">{{ $hijri->moonNight() }}</text>
</column>
