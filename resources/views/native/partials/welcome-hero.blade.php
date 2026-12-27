{{--
    First screen of the welcome: the moon between gold stars, the name, the
    niyyah hadith, what the app does, then start or take the tour.
    Params: hijriDay.
--}}
@use('App\Support\Motion')
<column ref="welcome-step-niyyah" class="w-full gap-5 pb-5">
    <column class="w-full bg-theme-header rounded-b-[32] items-center px-5 pt-10 pb-8 gap-1">
        <amal-moon :day="$hijriDay" lit="#F6E9C4|#F6E9C4" dark="#24484A|#24484A" gold="#E3CF98|#E3CF98" :moving="! Motion::reduced()" class="w-[220] h-[44]" />
        <text class="text-3xl font-bold text-theme-on-header text-center pt-2">{{ __('app.name') }}</text>
        <text class="text-base text-theme-gold-light text-center">{{ __('welcome.hero.tagline') }}</text>
        <text font="UthmanicHafs" class="text-[23] text-theme-gold-light text-center leading-relaxed pt-3">إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ</text>
        <text class="text-sm text-theme-on-header text-center">{{ __('welcome.niyyah.hadith') }} · {{ __('welcome.niyyah.source') }}</text>
    </column>

    <column class="w-full px-6 gap-4">
        @foreach (['track' => 'list-checks', 'review' => 'chart-line', 'remind' => 'bell'] as $feature => $icon)
            <row ref="welcome-feature-{{ $feature }}" class="w-full items-center gap-4">
                <column class="w-[44] h-[44] rounded-xl items-center justify-center {{ $feature === 'review' ? 'bg-theme-cat-sunnah-salah-tint' : 'bg-theme-cat-fard-salah-tint' }}">
                    <icon name="custom:{{ $icon }}" :size="22" class="{{ $feature === 'review' ? 'text-theme-cat-sunnah-salah' : 'text-theme-primary' }}" />
                </column>
                <column class="flex-1 gap-0">
                    <text class="text-base font-semibold text-theme-primary">{{ __("welcome.hero.{$feature}.title") }}</text>
                    <text class="text-sm text-theme-muted">{{ __("welcome.hero.{$feature}.body") }}</text>
                </column>
            </row>
        @endforeach
    </column>

    <column class="w-full px-6 pt-2 gap-3">
        <button ref="welcome-next" label="{{ __('welcome.niyyah.start') }}" variant="primary" @press="next" class="w-full" />
        <pressable ref="welcome-tour" @press="takeTour" :press-scale="0.97" a11y-label="{{ __('welcome.hero.tour') }}" class="w-full min-h-[52] flex-row items-center justify-center gap-2 rounded-2xl border border-theme-gold">
            <icon name="custom:compass" :size="20" class="text-theme-gold-ink" />
            <text class="text-base font-semibold text-theme-gold-ink">{{ __('welcome.hero.tour') }}</text>
        </pressable>
    </column>
</column>
