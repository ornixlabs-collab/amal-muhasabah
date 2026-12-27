@use('App\Support\TodayStyle')
@use('App\Support\Motion')
@php($darkTop = TodayStyle::hasDarkTop($style))
<column ref="today-root" class="relative w-full h-full bg-theme-background">
    @if ($darkTop)
        {{-- The header's colour carries on behind the status bar. --}}
        <amal-status-bar class="w-0 h-0" />
        <column ref="today-top" class="w-full safe-area-top {{ $style === TodayStyle::TIMELINE ? 'bg-theme-header' : ($sky->isNight ? 'bg-[#061F26]' : 'bg-[#0B4234]') }}" />
    @endif
    <amal-day-swipe
        ref="today-swipe"
        day="{{ $swipe['day'] }}"
        :newer="$swipe['newer']"
        prev="{{ $swipe['prev'] }}"
        next="{{ $swipe['next'] }}"
        :moving="! Motion::reduced()"
        on-swipe="onSwipe"
        a11y-label="{{ __('amal.today.swipe_area') }}"
        a11y-hint="{{ __('amal.today.swipe_hint') }}"
        class="w-full flex-1"
    >
        {{--
            Each card and amal group is a direct child of the scroll view: on
            Android that is a LazyColumn with one item per child, so only what
            is on screen gets built when switching to this tab. Each item rises
            and brightens into place after the skeleton (App\Support\Entrance);
            the poll that settles them sits in the first, always-visible item.
        --}}
        <scroll-view ref="today-screen" :auto-scroll-to="$tourScrollTo" auto-scroll-animated="true" class="w-full h-full bg-theme-background {{ $darkTop ? '' : 'safe-area-top' }}">
            @include('native.today.'.$style)
            @include('native.partials.tour-room')
        </scroll-view>
    </amal-day-swipe>

    @includeWhen($style === TodayStyle::STAR, 'native.today.category-sheet')
    @include('native.partials.save-ribbon', ['title' => $ribbonTitle ?? __('amal.copy.copied'), 'subtitle' => $ribbonHint ?? __('amal.copy.copied_hint'), 'belowStatusBar' => true])
    @include('native.partials.tour-card')
    @include('native.partials.celebration')
</column>
