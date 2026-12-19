@use('App\Support\Entrance')
@use('App\Icons\Android')
@use('App\Icons\Ios')
@use('App\Support\BanglaNumber')
@use('App\Support\DateText')
@use('App\Support\Motion')
@php($barArea = 120)
<stack class="w-full h-full bg-theme-background">
<scroll-view ref="review-screen" class="w-full h-full bg-theme-background">
    <column ref="enter-0" class="w-full p-3 gap-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @include('native.partials.entrance-poll')
        {{-- Month switcher; swiping works here only, so a swipe never lands in the notes. --}}
        <gesture-area
            ref="month-swipe"
            @swipe="onSwipe"
            a11y-label="{{ DateText::month($report->month) }}"
            a11y-hint="{{ __('review.previous_month') }} / {{ __('review.next_month') }}"
            class="w-full"
        >
        <column class="w-full rounded-xl bg-theme-header px-2 py-2 gap-1">
            <row class="w-full items-center">
                @if ($isEarliest)
                    <column class="w-[48] h-[48]" />
                @else
                    <pressable ref="month-previous" @press="previousMonth" :press-scale="0.88" a11y-label="{{ __('review.previous_month') }}" class="w-[48] h-[48] items-center justify-center rounded-full">
                        <icon :ios="Ios::ChevronLeft" :android="Android::ChevronLeft" :size="22" class="text-theme-gold-light" />
                    </pressable>
                @endif
                <text ref="month-name" class="flex-1 text-center text-base font-semibold text-theme-on-header">{{ DateText::month($report->month) }}</text>
                @if ($isCurrent)
                    <column class="w-[48] h-[48]" />
                @else
                    <pressable ref="month-next" @press="nextMonth" :press-scale="0.88" a11y-label="{{ __('review.next_month') }}" class="w-[48] h-[48] items-center justify-center rounded-full">
                        <icon :ios="Ios::ChevronRight" :android="Android::ChevronRight" :size="22" class="text-theme-gold-light" />
                    </pressable>
                @endif
            </row>
            @unless ($isCurrent)
                <row class="w-full justify-center pb-1">
                    <pressable ref="month-current" @press="goToCurrentMonth" :press-scale="0.94" a11y-label="{{ __('review.back_to_this_month') }}" class="min-h-[36] justify-center rounded-full border border-theme-gold-light px-4">
                        <text class="text-xs text-theme-gold-light">{{ __('review.back_to_this_month') }}</text>
                    </pressable>
                </row>
            @endunless
        </column>
        </gesture-area>

        @if (! $report->hasStarted)
            <text ref="month-not-started" class="text-sm text-theme-muted">{{ __('review.not_started') }}</text>
        @else
            {{-- Score --}}
            <row ref="month-score" class="w-full items-center gap-4 rounded-xl bg-theme-surface border border-theme-line p-4">
                <column class="items-center">
                    <text class="text-3xl font-bold text-theme-primary">{{ BanglaNumber::percent($report->ratio()) }}</text>
                    <text class="text-xs text-theme-muted">{{ __('review.score_label') }}</text>
                </column>
                <column class="flex-1 gap-1">
                    <text class="text-sm text-theme-ink">{{ __('week.score_detail', ['done' => BanglaNumber::digits($report->done), 'due' => BanglaNumber::digits($report->due)]) }}</text>
                    <progress-bar :value="$report->ratio()" class="w-full" />
                    <text class="text-xs text-theme-gold-ink">{{ __('review.full_days') }}: {{ BanglaNumber::digits($report->fullDays) }}</text>
                </column>
            </row>

            {{-- Weekly bars --}}
            <column ref="month-weeks" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-3">
                @if ($revealing)
                    <column native:poll="150ms" class="w-[0] h-[0]" />
                @endif
                <column class="w-full gap-0">
                    @include('native.partials.diamond-heading', ['title' => __('review.weeks_title')])
                    <text class="text-xs text-theme-muted">{{ __('review.weeks_hint') }}</text>
                </column>
                <row class="w-full items-end gap-2">
                    @foreach ($report->weeks as $index => $week)
                        @php($started = $week->due > 0)
                        @php($label = BanglaNumber::digits($week->start->day).'–'.BanglaNumber::digits($week->end()->day))
                        <column
                            ref="week-bar-{{ $index }}"
                            a11y-label="{{ __('review.week_bar_a11y', ['range' => DateText::range($week->start, $week->end()), 'percent' => $started ? BanglaNumber::percent($week->ratio()) : __('review.week_not_started')]) }}"
                            class="flex-1 items-center gap-1"
                        >
                            <text class="text-xs font-semibold {{ $started ? 'text-theme-primary' : 'text-theme-muted' }}">{{ $started ? BanglaNumber::percent($week->ratio()) : '–' }}</text>
                            <column class="w-full h-[{{ $barArea }}] items-center justify-end">
                                @if ($started)
                                    <rect
                                        class="w-[28] h-[{{ max(4, (int) round($week->ratio() * $barArea)) }}] rounded-md {{ $week->isCurrentWeek ? 'bg-theme-primary' : 'bg-theme-gold' }}"
                                        :opacity="$revealed ? 1 : 0"
                                        :translate-y="$revealed ? 0 : 18"
                                        :animate-duration="Motion::ms('progress')"
                                        animate-easing="ease-out"
                                    />
                                @else
                                    <rect class="w-[28] h-[4] rounded-md bg-theme-line" />
                                @endif
                            </column>
                            <text class="text-xs text-theme-muted">{{ $label }}</text>
                        </column>
                    @endforeach
                </row>
            </column>

            {{-- Streaks --}}
            @if ($report->isCurrentMonth)
                <column ref="month-streaks" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
                    @include('native.partials.diamond-heading', ['title' => __('review.streaks_title')])
                    @forelse ($report->streaks as $entry)
                        <row class="w-full items-center gap-3 min-h-[36]">
                            @include('native.partials.gold-star', ['size' => 16])
                            <text class="flex-1 text-sm text-theme-ink">{{ $entry->item->name }}</text>
                            <text class="text-sm font-semibold text-theme-gold-ink">{{ __('review.streak_days', ['days' => BanglaNumber::digits($entry->streak->current)]) }}</text>
                        </row>
                    @empty
                        <text class="text-sm text-theme-muted">{{ __('review.no_streaks') }}</text>
                    @endforelse
                </column>
            @endif

            {{-- Most consistent / weakest --}}
            <row class="w-full gap-3">
                @include('native.partials.item-score-card', ['ref' => 'month-consistent', 'title' => __('review.consistent_title'), 'score' => $report->mostConsistent, 'highlight' => true])
                @include('native.partials.item-score-card', ['ref' => 'month-weakest', 'title' => __('review.weakest_title'), 'score' => $report->weakest, 'highlight' => false])
            </row>

            {{-- Heatmap --}}
            <column ref="month-heatmap" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
                @include('native.partials.diamond-heading', ['title' => __('review.heatmap_title')])
                <row class="w-full items-center gap-1">
                    <column class="w-[92]" />
                    @foreach ($report->weeks as $index => $week)
                        <text class="flex-1 text-center text-xs text-theme-muted">{{ __('review.heatmap_week', ['n' => BanglaNumber::digits($index + 1)]) }}</text>
                    @endforeach
                </row>
                @foreach ($report->heatmap as $row)
                    <row class="w-full items-center gap-1">
                        <text class="w-[92] text-xs text-theme-ink">{{ $row->category->label() }}</text>
                        @foreach ($row->cells as $index => $cell)
                            @include('native.partials.heat-cell', ['category' => $row->category, 'index' => $index, 'value' => $cell])
                        @endforeach
                    </row>
                @endforeach
            </column>

            {{-- Notes --}}
            <column class="w-full rounded-xl bg-theme-surface border border-theme-gold-light p-4 gap-3">
                <outlined-text-input native:model="notes" label="{{ __('review.notes_label') }}" multiline min-lines="3" max-length="2000" class="w-full" />
                @include('native.partials.save-button', ['ref' => 'notes-save', 'action' => 'saveNotes', 'feedback' => $feedback])
            </column>
        @endif
    </column>
</scroll-view>
@include('native.partials.save-ribbon', ['feedback' => $feedback, 'title' => __('review.notes_saved')])
</stack>
