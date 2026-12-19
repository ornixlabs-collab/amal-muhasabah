@use('App\Support\Entrance')
@use('App\Support\BanglaNumber')
@use('App\Support\DateText')
<stack class="w-full h-full bg-theme-background">
<scroll-view class="w-full h-full bg-theme-background">
    <column ref="enter-0" class="w-full p-4 gap-4" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @include('native.partials.entrance-poll')
        <column ref="muhasabah-summary" class="w-full rounded-xl bg-theme-header p-4 gap-1">
            <text class="text-sm text-theme-gold-light">{{ DateText::range($start, $start->addDays(6)) }}</text>
            @if ($report)
                <row class="items-end gap-3">
                    <text class="text-3xl font-bold text-theme-on-header">{{ BanglaNumber::percent($report->ratio()) }}</text>
                    <text class="text-sm text-theme-on-header pb-1">{{ __('week.score_detail', ['done' => BanglaNumber::digits($report->done), 'due' => BanglaNumber::digits($report->due)]) }}</text>
                </row>
                @if ($best = $report->bestDay())
                    <text class="text-xs text-theme-gold-light">{{ __('week.best_day', ['day' => DateText::weekday($best->date)]) }}</text>
                @endif
            @endif
        </column>

        @if (! $started)
            <text class="text-sm text-theme-muted">{{ __('week.muhasabah.future_week') }}</text>
        @else
            <column class="w-full gap-2">
                @include('native.partials.diamond-heading', ['title' => __('week.muhasabah.heart')])
                <row class="w-full gap-2">
                    @for ($n = 1; $n <= $maxHeart; $n++)
                        @php($filled = $heartRating !== null && $n <= $heartRating)
                        <pressable
                            ref="heart-{{ $n }}"
                            @press="setHeart({{ $n }})"
                            :press-scale="0.85"
                            a11y-label="{{ __('week.muhasabah.heart_a11y', ['n' => BanglaNumber::digits($n), 'max' => BanglaNumber::digits($maxHeart)]) }}{{ $heartRating === $n ? ', '.__('amal.today.selected') : '' }}"
                            class="w-[48] h-[48] items-center justify-center"
                        >
                            <circle :size="30" :scale="$filled ? 1 : 0.8" :animate-duration="\App\Support\Motion::ms('check_pop')" animate-easing="ease-in-out" class="{{ $filled ? 'bg-theme-gold' : 'border-2 border-theme-line' }}" />
                        </pressable>
                    @endfor
                </row>
                <text class="text-xs text-theme-muted">{{ __('week.muhasabah.heart_hint') }}</text>
                @error('heartRating')
                    <text class="text-xs text-theme-destructive">{{ $message }}</text>
                @enderror
            </column>

            <outlined-text-input native:model="wentWell" label="{{ __('week.muhasabah.went_well') }}" multiline min-lines="3" max-length="2000" class="w-full" />
            <outlined-text-input native:model="shortfalls" label="{{ __('week.muhasabah.shortfalls') }}" multiline min-lines="3" max-length="2000" class="w-full" />
            <outlined-text-input native:model="tawbah" label="{{ __('week.muhasabah.tawbah') }}" multiline min-lines="2" max-length="2000" class="w-full" />

            <column class="w-full gap-2">
                @include('native.partials.diamond-heading', ['title' => __('week.muhasabah.resolutions')])
                <outlined-text-input native:model="resolution1" label="{{ __('week.muhasabah.resolution', ['n' => BanglaNumber::digits(1)]) }}" max-length="200" class="w-full" />
                <outlined-text-input native:model="resolution2" label="{{ __('week.muhasabah.resolution', ['n' => BanglaNumber::digits(2)]) }}" max-length="200" class="w-full" />
                <outlined-text-input native:model="resolution3" label="{{ __('week.muhasabah.resolution', ['n' => BanglaNumber::digits(3)]) }}" max-length="200" class="w-full" />
            </column>

            <outlined-text-input native:model="learned" label="{{ __('week.muhasabah.learned') }}" multiline min-lines="2" max-length="2000" class="w-full" />

            @include('native.partials.save-button', ['ref' => 'muhasabah-save', 'feedback' => $feedback])
        @endif
    </column>
</scroll-view>
@include('native.partials.save-ribbon', ['feedback' => $feedback, 'title' => __('week.muhasabah.saved_title')])
</stack>
