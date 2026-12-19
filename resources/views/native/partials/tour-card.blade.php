{{--
    The tour's card, floating over the real page at the bottom, above the
    tab bar. While the tour is elsewhere (or off) an empty absolute anchor
    keeps its place, so the page is not rebuilt when the card arrives.
    Params: tour (AppTour::card() or null).
--}}
@use('App\Support\Motion')
@if ($tour)
    <column ref="tour-card" class="absolute left-0 right-0 bottom-0 px-3 pb-3">
        <column class="w-full rounded-2xl bg-theme-surface border-2 border-theme-gold px-4 pt-3 pb-2 gap-1" :elevation="10">
            <row class="w-full items-center">
                <text ref="tour-count" class="flex-1 text-xs font-semibold text-theme-gold-ink">{{ $tour['countLine'] }}</text>
                <row class="gap-1 items-center">
                    @for ($dot = 0; $dot < $tour['total']; $dot++)
                        <rect class="{{ $dot === $tour['step'] ? 'w-[16]' : 'w-[6]' }} h-[6] rounded-full {{ $dot <= $tour['step'] ? 'bg-theme-gold' : 'bg-theme-gold/30' }}" />
                    @endfor
                </row>
            </row>
            <text ref="tour-title" class="text-lg font-bold text-theme-primary">{{ __("tour.steps.{$tour['key']}.title") }}</text>
            @foreach (__("tour.steps.{$tour['key']}.points") as $point)
                <row class="w-full gap-2 items-start">
                    <rect class="w-[7] h-[7] rounded-full bg-theme-gold mt-[7]" />
                    <text class="flex-1 text-sm leading-snug text-theme-ink">{{ $point }}</text>
                </row>
            @endforeach
            <row class="w-full items-center pt-1">
                @unless ($tour['isLast'])
                    <pressable ref="tour-skip" @press="tourSkip" :press-scale="0.95" a11y-label="{{ __('tour.skip') }}" class="min-h-[48] justify-center pr-3">
                        <text class="text-base text-theme-gold-ink">{{ __('tour.skip') }}</text>
                    </pressable>
                @endunless
                <column class="flex-1" />
                @unless ($tour['isFirst'])
                    <pressable ref="tour-back" @press="tourBack" :press-scale="0.95" a11y-label="{{ __('tour.back') }}" class="min-h-[48] px-4 mr-2 justify-center rounded-xl border border-theme-gold">
                        <text class="text-base font-semibold text-theme-gold-ink">{{ __('tour.back') }}</text>
                    </pressable>
                @endunless
                <pressable ref="tour-next" @press="tourNext" :press-scale="0.95" a11y-label="{{ $tour['isLast'] ? __('tour.finish') : __('tour.next') }}" class="min-h-[48] px-5 justify-center rounded-xl bg-theme-primary">
                    <text class="text-base font-semibold text-theme-on-primary">{{ $tour['isLast'] ? __('tour.finish') : __('tour.next') }}</text>
                </pressable>
            </row>
        </column>
    </column>
@else
    <column ref="tour-anchor" class="absolute top-0 left-0 w-0 h-0" />
@endif
