{{--
    Loading skeleton for the today screen, in the look chosen in Settings;
    pulses natively. It draws the real cards' shells at their real sizes so
    the content fills in without moving. Keep the heights in step with the
    views in native/today.
--}}
@use('App\Support\Skeleton')
@use('App\Support\TodayStyle')
@php($style = TodayStyle::current())
<column class="w-full h-full bg-theme-background">
    @if (TodayStyle::hasDarkTop($style))
        <amal-status-bar class="w-0 h-0" />
        <column class="w-full safe-area-top {{ $style === TodayStyle::TIMELINE ? 'bg-theme-header' : 'bg-[#0B4234]' }}" />
    @endif
    <scroll-view class="w-full flex-1 bg-theme-background {{ TodayStyle::hasDarkTop($style) ? '' : 'safe-area-top' }}">
        @include('native.skeletons.today-'.$style)
    </scroll-view>
</column>
