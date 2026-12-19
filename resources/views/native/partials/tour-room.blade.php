{{--
    Room below a page's last item while the tour runs, so a spot near the
    bottom can still scroll up clear of the tour card. Last child of the
    page's scroll view. Params: tour.
--}}
@if ($tour)
    <column ref="tour-room" class="w-full h-[460]" />
@endif
