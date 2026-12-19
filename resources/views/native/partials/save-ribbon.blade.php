@use('App\Icons\Android')
@use('App\Icons\Ios')
@use('App\Support\Motion')
@use('App\Support\SaveFeedback')
{{--
    Confirmation ribbon over the top of the screen, in the journal's gold on
    cream in light and dark mode alike. The first frame is drawn invisible and
    lifted, so the next redraw fades and slides it in; it eases away the same
    way. A gold progress bar drains in one native slide while it stays: the
    bar sits in a tappable track because Android clips only tappable rounded
    nodes, and tapping the track sends the ribbon away, as the close button
    does. Polls only while shown.
    Params: feedback, title; optional subtitle, belowStatusBar (on a screen
    that draws up to the top edge, such as Today).
--}}
@if (SaveFeedback::isVisible($feedback))
    <row class="absolute top-0 left-0 w-full px-4 pt-3 {{ ($belowStatusBar ?? false) ? 'safe-area-top' : '' }}">
        <column
            ref="save-ribbon"
            native:poll="250ms"
            class="flex-1 rounded-xl bg-[#F7ECCF] border border-[#B8913A] pb-3"
            :elevation="6"
            :opacity="$feedback === SaveFeedback::SHOWN ? 1 : 0"
            :translate-y="$feedback === SaveFeedback::SHOWN ? 0 : -12"
            :animate-duration="Motion::ms('save_feedback')"
            animate-easing="ease-in-out"
            a11y-label="{{ $title }}"
        >
            <row class="w-full items-center gap-3 pl-4 pr-1 py-2">
                @include('native.partials.gold-star', ['size' => 22, 'centre' => 'bg-[#F7ECCF]'])
                <column class="flex-1 gap-0">
                    <text class="text-base font-semibold text-[#0D4A3A]">{{ $title }}</text>
                    <text class="text-xs text-[#6B5420]">{{ $subtitle ?? __('app.saved_dua') }}</text>
                </column>
                <pressable
                    ref="save-ribbon-close"
                    @press="dismissSaved"
                    :press-scale="0.88"
                    a11y-label="{{ __('app.close') }}"
                    class="w-[44] h-[44] items-center justify-center rounded-full"
                >
                    <icon :ios="Ios::Xmark" :android="Android::Close" :size="18" class="text-[#6B5420]" />
                </pressable>
            </row>
            <pressable
                ref="save-ribbon-track"
                @press="dismissSaved"
                :press-scale="1"
                a11y-label="{{ __('app.close') }}"
                class="mx-4 h-[4px] rounded-full bg-[#B8913A]/25"
            >
                <rect
                    ref="save-ribbon-bar"
                    class="w-full h-[4px] rounded-full bg-[#B8913A]"
                    :translate-x="$feedback === SaveFeedback::ENTERING ? 0 : -SaveFeedback::BAR_TRAVEL_DP"
                    :animate-duration="Motion::reduced() ? 0 : SaveFeedback::LEAVE_AT_MS - SaveFeedback::ENTER_MS"
                    animate-easing="linear"
                />
            </pressable>
        </column>
    </row>
@else
    {{--
        Holds the ribbon's place while it is away. The renderer lays out a
        container with any absolute child differently from one without, so
        without this the whole screen would be rebuilt (scroll back to the
        top) the moment the ribbon appears.
    --}}
    <column ref="save-ribbon-anchor" class="absolute top-0 left-0 w-0 h-0" />
@endif
