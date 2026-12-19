{{--
    A tab's title, drawn in the page instead of the system top bar: every
    tab hides that bar (like আজ), so switching tabs never shows or hides it
    and nothing jumps. Also drawn by the skeletons, at the same place.
    Params: title.
--}}
<column ref="screen-title" class="w-full px-4 pt-4 pb-1">
    <text class="text-2xl font-bold text-theme-primary">{{ $title }}</text>
</column>
