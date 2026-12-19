{{--
    The time now. Asks for the next redraw when the minute changes, which
    also moves the countdown and the sky. Today only.
    (native:poll takes only fixed intervals; native-poll is what it becomes.)
    Params: class.
--}}
@use('App\Support\DateText')
<column :native-poll="DateText::untilNextMinute(now())" class="w-0 h-0" />
<text ref="today-clock" a11y-label="{{ __('amal.today.clock', ['time' => DateText::time(now())]) }}" class="{{ $class }}">{{ DateText::time(now()) }}</text>
