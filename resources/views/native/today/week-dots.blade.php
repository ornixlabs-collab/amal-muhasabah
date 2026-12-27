{{--
    The week as a row of dots: the shown day is a gold bar, the others small
    dots. It says the days swipe sideways; a tap on a dot opens that day.
    Params: week (list of date, label, current), onDark.
--}}
<row ref="today-week" a11y-label="{{ __('amal.today.swipe_hint') }}" class="items-center justify-center">
    @foreach ($week as $day)
        <pressable ref="today-week-{{ $loop->index }}" @press="goToDate('{{ $day['date'] }}')" :press-scale="0.9" a11y-label="{{ $day['label'] }}" class="w-[18] h-[24] items-center justify-center">
            @if ($day['current'])
                <column class="w-[16] h-[5] rounded-full {{ $onDark ? 'bg-[#FFDF85]' : 'bg-theme-gold' }}" />
            @else
                <column :opacity="$onDark ? 0.5 : 0.35" class="w-[5] h-[5] rounded-full {{ $onDark ? 'bg-[#FFFFFF]' : 'bg-theme-muted' }}" />
            @endif
        </pressable>
    @endforeach
</row>
