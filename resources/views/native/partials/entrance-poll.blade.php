{{--
    Asks for the one redraw that lets freshly loaded content settle into
    place (App\Support\Entrance). Gone once it has, so the screen stops
    polling. Keep the interval just above Entrance::ENTER_MS.
    Params: entering.
--}}
@if ($entering)
    <column ref="entrance-poll" native:poll="60ms" class="w-0 h-0" />
@endif
