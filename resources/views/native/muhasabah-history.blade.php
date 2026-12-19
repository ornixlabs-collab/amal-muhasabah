@use('App\Support\Entrance')
@use('App\Support\BanglaNumber')
@use('App\Support\DateText')
@use('App\Models\WeeklyMuhasabah')
<scroll-view class="w-full h-full bg-theme-background">
    <column ref="enter-0" class="w-full p-4 gap-2" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @include('native.partials.entrance-poll')
        @forelse ($entries as $entry)
            <pressable
                ref="history-{{ $entry->week_start->toDateString() }}"
                @press="open({{ $entry->id }})"
                :press-scale="0.98"
                a11y-label="{{ DateText::range($entry->week_start, $entry->week_start->addDays(6)) }}, {{ BanglaNumber::percent($entry->scoreRatio()) }}"
                class="w-full min-h-[56] flex-row items-center gap-3 rounded-xl bg-theme-surface border border-theme-line p-4"
            >
                <column class="flex-1 gap-1">
                    <text class="text-sm font-semibold text-theme-ink">{{ DateText::range($entry->week_start, $entry->week_start->addDays(6)) }}</text>
                    @include('native.partials.heart-dots', ['rating' => $entry->heart_rating, 'max' => WeeklyMuhasabah::MAX_HEART, 'size' => 8])
                </column>
                <text class="text-xl font-bold text-theme-primary">{{ BanglaNumber::percent($entry->scoreRatio()) }}</text>
            </pressable>
        @empty
            <column ref="history-empty" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4">
                <text class="text-sm text-theme-muted">{{ __('week.muhasabah.history_empty') }}</text>
            </column>
        @endforelse
    </column>
</scroll-view>
