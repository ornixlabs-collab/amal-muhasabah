@use('App\Support\Adhkar')
<column ref="adhkar-screen" class="w-full h-full bg-theme-background">
    <pager
        ref="adhkar-sets"
        horizontal
        :tabs="array_map(fn (string $choice): string => __('adhkar.sets.'.$choice), Adhkar::SETS)"
        :page="$setIndex"
        on-page-change="showSet"
        report-on-settle
        tab-indicator-style="pill"
        tab-indicator-color="theme-gold-light"
        tab-active-color="#1D2A25"
        tab-color="theme-muted"
        tab-track-color="theme-surface"
        tab-track-border-color="theme-line"
        tab-divider-color="transparent"
        class="w-full h-full pt-2"
    >
        @foreach (Adhkar::SETS as $choice)
            @include('native.adhkar.list', ['set' => $choice, 'data' => $sets[$choice]])
        @endforeach
    </pager>
</column>
