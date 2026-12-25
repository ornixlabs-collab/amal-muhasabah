@use('App\Support\BanglaNumber')
@use('App\Support\DateText')
@use('App\Support\Entrance')
<scroll-view ref="prayer-settings" class="w-full h-full bg-theme-background">
    <column ref="enter-0" class="w-full p-4 gap-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @include('native.partials.entrance-poll')

        {{-- Today's times, so every change shows its effect at once --}}
        <column ref="prayer-today" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
            @include('native.partials.diamond-heading', ['title' => __('prayer.times_title')])
            @foreach ($times as $name => $time)
                <row class="w-full items-center min-h-[32]">
                    <text class="flex-1 text-base text-theme-ink">{{ __('prayer.names.'.$name) }}</text>
                    <text ref="prayer-settings-{{ $name }}" class="text-base font-semibold text-theme-primary">{{ DateText::time($time) }}</text>
                </row>
                @if ($name === 'fajr')
                    <row class="w-full items-center min-h-[28]">
                        <text class="flex-1 text-sm text-theme-muted">{{ __('prayer.names.sunrise') }}</text>
                        <text class="text-sm text-theme-muted">{{ DateText::time($sunrise) }}</text>
                    </row>
                @endif
            @endforeach
        </column>

        {{-- Location --}}
        <column ref="prayer-location" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-3">
            @include('native.partials.diamond-heading', ['title' => __('prayer.location')])
            @include('native.partials.location-picker')
        </column>

        {{-- Method and Asr school --}}
        <column ref="prayer-method-card" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-3">
            @include('native.partials.diamond-heading', ['title' => __('prayer.method')])
            <select ref="prayer-method" :options="$methodOptions" value="{{ $methodLabel }}" label="{{ __('prayer.method') }}" @change="setMethod" />
            <text class="text-sm text-theme-muted">{{ __('prayer.method_hint') }}</text>
            <text class="text-sm font-semibold text-theme-ink">{{ __('prayer.school') }}</text>
            <row class="w-full gap-2">
                @foreach ($schools as $index => $option)
                    @include('native.partials.choice-button', [
                        'ref' => 'prayer-school-'.strtolower($option),
                        'action' => "setSchool({$index})",
                        'label' => __("prayer.schools.$option"),
                        'selected' => $option === $school,
                    ])
                @endforeach
            </row>
        </column>

        {{-- Friday (Jumu'ah) mode --}}
        <column ref="prayer-jumuah" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-1">
            @include('native.partials.diamond-heading', ['title' => __('prayer.jumuah.title')])
            @include('native.partials.settings-toggle', ['ref' => 'jumuah-mode', 'action' => 'setJumuahMode', 'title' => __('prayer.jumuah.mode'), 'hint' => __('prayer.jumuah.mode_hint'), 'value' => $jumuahMode, 'first' => true])
            @include('native.partials.settings-toggle', ['ref' => 'jumuah-prays', 'action' => 'setJumuahPrays', 'title' => __('prayer.jumuah.prays'), 'hint' => __('prayer.jumuah.prays_hint'), 'value' => $jumuahPrays, 'first' => false])
        </column>

        {{-- Hijri adjustment --}}
        <column ref="prayer-hijri" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-3">
            @include('native.partials.diamond-heading', ['title' => __('prayer.hijri_adjust')])
            <text ref="prayer-hijri-today" class="text-base font-semibold text-theme-ink">{{ $hijriToday }}</text>
            <row class="w-full items-center gap-3">
                <pressable ref="hijri-minus" @press="adjustHijri(-1)" :press-scale="0.92" a11y-label="−1" class="w-[48] h-[48] items-center justify-center rounded-full border border-theme-gold">
                    <text class="text-xl font-bold text-theme-gold-ink">−</text>
                </pressable>
                <text ref="hijri-adjust-value" class="flex-1 text-center text-lg font-semibold text-theme-primary">{{ BanglaNumber::digits(($hijriAdjust > 0 ? '+' : '').$hijriAdjust) }} · {{ __('prayer.days', ['n' => BanglaNumber::digits(abs($hijriAdjust))]) }}</text>
                <pressable ref="hijri-plus" @press="adjustHijri(1)" :press-scale="0.92" a11y-label="+1" class="w-[48] h-[48] items-center justify-center rounded-full border border-theme-gold">
                    <text class="text-xl font-bold text-theme-gold-ink">+</text>
                </pressable>
            </row>
            <text class="text-sm text-theme-muted">{{ __('prayer.hijri_adjust_hint') }}</text>
        </column>
    </column>
</scroll-view>
