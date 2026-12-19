{{--
    The time now: "রাত ১২:০৮ মিনিট", the part of the day and the minutes
    word smaller beside the large time. Asks for the next redraw when the
    minute changes, which also moves the countdown and the sky. Today only.
    (native:poll takes only fixed intervals; native-poll is what it becomes.)
    Params: class (the large time), tone (size and colour of the side words),
    align (row alignment, default start).
--}}
@use('App\Support\DateText')
@php($clock = DateText::clock(now()))
<column :native-poll="DateText::untilNextMinute(now())" class="w-0 h-0" />
<row a11y-label="{{ __('amal.today.clock', ['time' => trim($clock['period'].' '.$clock['time'].' '.$clock['suffix'])]) }}" class="items-end gap-[6] {{ $align ?? '' }}">
    @if ($clock['period'] !== '')
        <text ref="today-clock-period" class="font-semibold mb-[5] {{ $tone ?? 'text-lg' }}">{{ $clock['period'] }}</text>
    @endif
    <text ref="today-clock" class="{{ $class }}">{{ $clock['time'] }}</text>
    @if ($clock['suffix'] !== '')
        <text ref="today-clock-suffix" class="font-semibold mb-[5] {{ $tone ?? 'text-lg' }}">{{ $clock['suffix'] }}</text>
    @endif
</row>
