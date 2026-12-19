@use('App\Icons\Ios')
@use('App\Icons\Android')
@use('App\Support\BanglaNumber')
@use('App\Support\DateText')
@use('App\Support\Entrance')
@use('App\Support\TourSpot')
<column class="relative w-full h-full">
    <gesture-area
        @swipe="onSwipe"
        a11y-label="{{ __('app.titles.week') }}"
        a11y-hint="{{ __('week.previous_week') }} / {{ __('week.next_week') }}"
        class="w-full h-full bg-theme-background"
    >
        {{--
            Every card and every grid row is a direct child of the scroll view:
            on Android that is a LazyColumn with one item per child, so only the
            rows on screen are built and switching to this tab stays smooth. The
            grid is drawn as one card from its pieces (rounded top, side borders,
            rounded bottom). Items rise and brighten into place after the
            skeleton (App\Support\Entrance); the settling poll sits in the first.
        --}}
        <scroll-view ref="week-screen" :auto-scroll-to="$tourScrollTo" auto-scroll-animated="true" class="w-full h-full bg-theme-background safe-area-top">
            @include('native.partials.screen-title', ['title' => $screenTitle])
            <column ref="enter-0" class="w-full px-3 pt-3" :opacity="TourSpot::opacity($tour, 'switcher', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'switcher')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
                @include('native.partials.entrance-poll')
                {{-- Week switcher --}}
                <column class="w-full rounded-xl bg-theme-header px-2 py-2 gap-1">
                    <row class="w-full items-center">
                        <pressable ref="week-previous" @press="previousWeek" :press-scale="0.88" a11y-label="{{ __('week.previous_week') }}" class="w-[48] h-[48] items-center justify-center rounded-full">
                            <icon :ios="Ios::ChevronLeft" :android="Android::ChevronLeft" :size="22" class="text-theme-gold-light" />
                        </pressable>
                        <text ref="week-range" class="flex-1 text-center text-base font-semibold text-theme-on-header">{{ DateText::range($report->start, $report->end()) }}</text>
                        @if ($isCurrent)
                            <column class="w-[48] h-[48]" />
                        @else
                            <pressable ref="week-next" @press="nextWeek" :press-scale="0.88" a11y-label="{{ __('week.next_week') }}" class="w-[48] h-[48] items-center justify-center rounded-full">
                                <icon :ios="Ios::ChevronRight" :android="Android::ChevronRight" :size="22" class="text-theme-gold-light" />
                            </pressable>
                        @endif
                    </row>
                    @unless ($isCurrent)
                        <row class="w-full justify-center pb-1">
                            <pressable ref="week-current" @press="goToCurrentWeek" :press-scale="0.94" a11y-label="{{ __('week.back_to_this_week') }}" class="min-h-[36] justify-center rounded-full border border-theme-gold-light px-4">
                                <text class="text-xs text-theme-gold-light">{{ __('week.back_to_this_week') }}</text>
                            </pressable>
                        </row>
                    @endunless
                </column>
            </column>

            <column ref="enter-1" class="w-full px-3 pt-3" :opacity="TourSpot::opacity($tour, 'summary', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'summary')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(1)" animate-easing="ease-out">
                {{-- Score --}}
                <row
                    ref="week-score-card"
                    a11y-label="{{ __('week.score_a11y', ['done' => BanglaNumber::digits($report->done), 'due' => BanglaNumber::digits($report->due), 'percent' => BanglaNumber::percent($report->ratio())]) }}"
                    class="w-full items-center gap-4 rounded-xl bg-theme-surface border border-theme-line p-4"
                >
                    <column class="items-center">
                        <text ref="week-percent" class="text-3xl font-bold text-theme-primary">{{ BanglaNumber::percent($report->ratio()) }}</text>
                        <text class="text-xs text-theme-muted">{{ __('week.score_label') }}</text>
                    </column>
                    <column class="flex-1 gap-1">
                        <text class="text-sm text-theme-ink">{{ __('week.score_detail', ['done' => BanglaNumber::digits($report->done), 'due' => BanglaNumber::digits($report->due)]) }}</text>
                        <progress-bar :value="$report->ratio()" class="w-full" />
                        @if ($best = $report->bestDay())
                            <text class="text-xs text-theme-gold-ink">{{ __('week.best_day', ['day' => DateText::weekday($best->date)]) }}</text>
                        @endif
                    </column>
                </row>
            </column>

            <column ref="enter-2" class="w-full px-3 pt-3" :opacity="TourSpot::opacity($tour, 'muhasabah', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'muhasabah')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(2)" animate-easing="ease-out">
                {{-- Muhasabah --}}
                <column ref="muhasabah-card" class="w-full rounded-xl bg-theme-surface p-4 gap-2 border {{ $isFriday && ! $entry->exists ? 'border-2 border-theme-gold' : 'border-theme-line' }}">
                    @include('native.partials.diamond-heading', ['title' => __('week.muhasabah.card_title')])
                    @if ($isFriday && ! $entry->exists)
                        <text class="text-sm font-semibold text-theme-gold-ink">{{ __('week.muhasabah.friday_prompt') }}</text>
                    @endif
                    @if ($entry->exists)
                        <text class="text-sm text-theme-muted">{{ __('week.muhasabah.card_saved') }}</text>
                        @include('native.partials.heart-dots', ['rating' => $entry->heart_rating, 'max' => \App\Models\WeeklyMuhasabah::MAX_HEART])
                    @else
                        <text class="text-sm text-theme-muted">{{ __('week.muhasabah.card_empty') }}</text>
                    @endif
                    <row class="w-full gap-2 mt-1">
                        <button ref="open-muhasabah" label="{{ $entry->exists ? __('week.muhasabah.open') : __('week.muhasabah.write') }}" variant="primary" @press="openMuhasabah" class="flex-1" />
                        <button ref="muhasabah-history" label="{{ __('week.muhasabah.history') }}" variant="ghost" @press="openHistory" class="flex-1" />
                    </row>
                </column>
            </column>

            {{-- Grid: header --}}
            <column ref="enter-grid" class="w-full px-3 pt-3" :opacity="TourSpot::opacity($tour, 'grid', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'grid')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(3)" animate-easing="ease-out">
                <row ref="week-grid" class="w-full items-end px-2 pt-2 pb-1 rounded-t-xl bg-theme-surface border-t border-x border-theme-line">
                    <text class="flex-1 text-xs text-theme-muted">{{ __('week.grid_hint') }}</text>
                    @foreach ($report->days as $day)
                        <column class="w-[38] items-center {{ $day->isToday ? 'bg-theme-gold/10 rounded-t-md' : '' }}">
                            <text class="text-[11px] font-semibold {{ $day->isToday ? 'text-theme-gold-ink' : 'text-theme-ink' }}">{{ DateText::shortWeekday($day->date) }}</text>
                            <text class="text-[11px] text-theme-muted">{{ BanglaNumber::digits($day->date->day) }}</text>
                        </column>
                    @endforeach
                </row>
            </column>

            @foreach ($report->sections as $section)
                <column ref="enter-section-{{ $section->category->value }}" class="w-full px-3" :opacity="TourSpot::opacity($tour, 'grid', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'grid')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(4)" animate-easing="ease-out">
                    <row class="w-full items-center gap-2 px-3 pt-3 pb-1 bg-theme-surface border-x border-theme-line">
                        <rect :width="7" :height="7" rotate="45" class="bg-theme-gold" />
                        <text class="text-sm font-semibold text-theme-primary">{{ $section->category->label() }}</text>
                    </row>
                </column>
                @foreach ($section->rows as $row)
                    <column ref="enter-row-{{ $row->item->id }}" class="w-full px-3" :opacity="TourSpot::opacity($tour, 'grid', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'grid')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(5)" animate-easing="ease-out">
                        <column class="w-full px-2 bg-theme-surface border-x border-theme-line">
                            <row class="w-full items-center border-t border-theme-line/50">
                                <column class="flex-1 pr-1 py-1">
                                    <text class="text-xs text-theme-ink">{{ $row->item->name }}</text>
                                    <text class="text-[11px] text-theme-muted">{{ BanglaNumber::fraction($row->done, $row->due) }}</text>
                                </column>
                                @foreach ($report->days as $offset => $day)
                                    @include('native.partials.week-cell', ['row' => $row, 'day' => $day, 'offset' => $offset, 'cell' => $row->cells[$day->date->toDateString()]])
                                @endforeach
                            </row>
                        </column>
                    </column>
                @endforeach
            @endforeach

            {{-- Grid: day scores --}}
            <column ref="enter-scores" class="w-full px-3 pb-3" :opacity="TourSpot::opacity($tour, 'grid', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'grid')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(5)" animate-easing="ease-out">
                <column class="w-full px-2 pb-2 rounded-b-xl bg-theme-surface border-b border-x border-theme-line">
                    <row class="w-full items-center pt-2 mt-1 border-t border-theme-line">
                        <text class="flex-1 text-xs font-semibold text-theme-primary">{{ __('week.day_score') }}</text>
                        @foreach ($report->days as $day)
                            <column class="w-[38] items-center">
                                @if ($day->progress)
                                    <text ref="day-score-{{ $day->date->toDateString() }}" class="text-[11px] font-semibold {{ $day->progress->isComplete() ? 'text-theme-gold-ink' : 'text-theme-ink' }}">{{ BanglaNumber::percent($day->progress->ratio()) }}</text>
                                @endif
                            </column>
                        @endforeach
                    </row>
                </column>
            </column>
            @include('native.partials.tour-room')
        </scroll-view>
    </gesture-area>
    @include('native.partials.tour-card')
</column>
