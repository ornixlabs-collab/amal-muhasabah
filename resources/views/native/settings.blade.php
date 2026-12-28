@use('App\Support\Entrance')
@use('App\Support\TourSpot')
<column class="relative w-full h-full">
    <scroll-view ref="settings-screen" class="w-full h-full bg-theme-background safe-area-top" :auto-scroll-to="$tourScrollTo" auto-scroll-animated="true">
        @include('native.partials.screen-title', ['title' => $screenTitle])
        <column ref="enter-0" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'prayer', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'prayer')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.entrance-poll')
            {{-- Prayer times and reminders --}}
            <column ref="settings-prayer" class="w-full rounded-xl bg-theme-surface {{ TourSpot::isLit($tour, 'prayer') ? 'border-2 border-theme-gold' : 'border border-theme-line' }} p-4 gap-1">
                @include('native.partials.diamond-heading', ['title' => __('settings.sections.prayer')])
                @include('native.partials.settings-link', ['ref' => 'open-prayer', 'action' => 'openPrayer', 'title' => __('prayer.settings_title'), 'summary' => $prayerSummary])
                @include('native.partials.settings-link', ['ref' => 'open-reminders', 'action' => 'openReminders', 'title' => __('reminders.title'), 'summary' => $remindersSummary])
                @include('native.partials.settings-link', ['ref' => 'open-adhkar', 'action' => 'openAdhkar', 'title' => __('adhkar.title'), 'summary' => __('adhkar.settings_summary')])
            </column>
        </column>
        <column ref="enter-1" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'alarm', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'alarm')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            {{-- Tahajjud alarm page --}}

            <column ref="settings-alarm" class="w-full rounded-xl bg-theme-surface {{ TourSpot::isLit($tour, 'alarm') ? 'border-2 border-theme-gold' : 'border border-theme-line' }} p-4 gap-3">
                @include('native.partials.diamond-heading', ['title' => __('alarm.title')])
                <text class="text-sm text-theme-muted">{{ __('alarm.hint') }}</text>
                <row class="w-full gap-2">
                    @foreach ($alarmStyles as $index => $style)
                        @include('native.partials.choice-button', ['ref' => "alarm-style-{$style}", 'action' => "setAlarmStyle({$index})", 'label' => __("alarm.styles.$style"), 'selected' => $style === $alarmStyle])
                    @endforeach
                </row>
                <text ref="alarm-style-hint" class="text-xs text-theme-muted">{{ __("alarm.style_hints.$alarmStyle") }}</text>
                <button ref="alarm-preview" label="{{ __('alarm.preview') }}" variant="secondary" @press="previewAlarm" class="w-full" />
            </column>
        </column>
        <column ref="enter-2" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'language', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'language')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            {{-- Appearance --}}

            <column ref="settings-language" class="w-full rounded-xl bg-theme-surface {{ TourSpot::isLit($tour, 'language') ? 'border-2 border-theme-gold' : 'border border-theme-line' }} p-4 gap-3">
                @include('native.partials.diamond-heading', ['title' => __('settings.sections.look')])
                <text class="text-sm font-semibold text-theme-ink">{{ __('app.settings.language') }}</text>
                <row class="w-full gap-2">
                    @foreach ($languages as $index => $locale)
                        @include('native.partials.choice-button', ['ref' => "language-{$locale}", 'action' => "setLanguage({$index})", 'label' => __("app.languages.$locale"), 'selected' => $locale === $current])
                    @endforeach
                </row>
                <text class="text-sm font-semibold text-theme-ink">{{ __('settings.theme') }}</text>
                <row class="w-full gap-2">
                    @foreach ($themes as $index => $option)
                        @include('native.partials.choice-button', ['ref' => "theme-{$option}", 'action' => "setTheme({$index})", 'label' => __("settings.themes.$option"), 'selected' => $option === $theme])
                    @endforeach
                </row>
                <text class="text-xs text-theme-muted">{{ __('settings.theme_hint') }}</text>
                @if ($theme !== 'light')
                    @include('native.partials.dark-theme-choice')
                @endif
                <column ref="settings-today-style" class="w-full gap-3">
                    <text class="text-sm font-semibold text-theme-ink">{{ __('app.settings.today_style') }}</text>
                    <row class="w-full gap-2">
                        @foreach ($todayStyles as $index => $style)
                            @include('native.partials.choice-button', ['ref' => "today-style-{$style}", 'action' => "setTodayStyle({$index})", 'label' => __("app.today_styles.$style"), 'selected' => $style === $todayStyle])
                        @endforeach
                    </row>
                    <text ref="today-style-hint" class="text-xs text-theme-muted">{{ __("app.today_style_hints.$todayStyle") }}</text>
                </column>
                <column ref="settings-tab-style" class="w-full gap-3">
                    <text class="text-sm font-semibold text-theme-ink">{{ __('app.settings.tab_style') }}</text>
                    <row class="w-full gap-2">
                        @foreach ($tabStyles as $index => $style)
                            @include('native.partials.choice-button', ['ref' => "tab-style-{$style}", 'action' => "setTabStyle({$index})", 'label' => __("app.tab_styles.$style"), 'selected' => $style === $tabStyle])
                        @endforeach
                    </row>
                </column>
            </column>
        </column>
        <column ref="enter-3" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'feel', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'feel')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            {{-- Sound and feel --}}

            <column ref="settings-feel" class="w-full rounded-xl bg-theme-surface {{ TourSpot::isLit($tour, 'feel') ? 'border-2 border-theme-gold' : 'border border-theme-line' }} p-4 gap-2">
                @include('native.partials.diamond-heading', ['title' => __('settings.sections.feel')])
                @include('native.partials.settings-toggle', ['ref' => 'pref-sound', 'action' => 'setSound', 'title' => __('settings.sound'), 'hint' => __('settings.sound_hint'), 'value' => $sound, 'first' => true])
                @include('native.partials.settings-toggle', ['ref' => 'pref-haptics', 'action' => 'setHaptics', 'title' => __('settings.haptics'), 'hint' => __('settings.haptics_hint'), 'value' => $haptics, 'first' => false])
                @include('native.partials.settings-toggle', ['ref' => 'pref-reduce-motion', 'action' => 'setReduceMotion', 'title' => __('settings.reduce_motion'), 'hint' => __('settings.reduce_motion_hint'), 'value' => $reduceMotion, 'first' => false])
            </column>
        </column>
        <column ref="enter-4" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'week', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'week')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            {{-- Week start --}}

            <column ref="settings-week" class="w-full rounded-xl bg-theme-surface {{ TourSpot::isLit($tour, 'week') ? 'border-2 border-theme-gold' : 'border border-theme-line' }} p-4 gap-3">
                @include('native.partials.diamond-heading', ['title' => __('settings.week_start')])
                <row class="w-full gap-2">
                    @foreach ($weekStarts as $index => $day)
                        @include('native.partials.choice-button', ['ref' => "week-start-{$day}", 'action' => "setWeekStart({$index})", 'label' => __("settings.weekdays.$day"), 'selected' => $day === $weekStart])
                    @endforeach
                </row>
                <text class="text-xs text-theme-muted">{{ __('settings.week_start_hint') }}</text>
            </column>
        </column>
        <column ref="enter-5" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'data', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'data')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            {{-- Backup and reports --}}

            <column ref="settings-data" class="w-full rounded-xl bg-theme-surface {{ TourSpot::isLit($tour, 'data') ? 'border-2 border-theme-gold' : 'border border-theme-line' }} p-4 gap-3">
                @include('native.partials.diamond-heading', ['title' => __('settings.sections.data')])
                <text class="text-sm text-theme-muted">{{ __('settings.backup.save_hint') }}</text>
                <button ref="backup-save" label="{{ __('settings.backup.save') }}" variant="primary" @press="saveBackup" class="w-full" />
                @if ($restorePath !== '')
                    <column ref="restore-confirm" class="w-full gap-2 rounded-lg border border-theme-gold p-3">
                        <text class="text-sm text-theme-ink">{{ __('settings.backup.restore_confirm', ['name' => $restoreName]) }}</text>
                        <row class="w-full gap-2">
                            <button ref="restore-cancel" label="{{ __('settings.backup.cancel') }}" variant="ghost" @press="cancelRestore" class="flex-1" />
                            <button ref="restore-yes" label="{{ __('settings.backup.restore_yes') }}" variant="primary" @press="confirmRestore" class="flex-1" />
                        </row>
                    </column>
                @else
                    <button ref="backup-restore" label="{{ __('settings.backup.restore') }}" variant="secondary" @press="pickBackup" class="w-full" />
                @endif
                @if ($dataMessage !== '')
                    <text ref="data-message" class="text-sm {{ $dataMessageIsError ? 'text-theme-destructive' : 'text-theme-primary' }}">{{ $dataMessage }}</text>
                @endif
                <button ref="report-week" label="{{ __('settings.reports.week') }}" variant="ghost" @press="shareWeek" class="w-full" />
                <button ref="report-month" label="{{ __('settings.reports.month') }}" variant="ghost" @press="shareMonth" class="w-full" />
            </column>
        </column>
        <column ref="enter-6" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'reset', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'reset')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            {{-- Start over --}}

            <column ref="settings-reset" class="w-full rounded-xl bg-theme-surface {{ TourSpot::isLit($tour, 'reset') ? 'border-2 border-theme-gold' : 'border border-theme-line' }} p-4 gap-3">
                @include('native.partials.diamond-heading', ['title' => __('settings.sections.reset')])
                <text class="text-sm text-theme-muted">{{ __('settings.reset.hint') }}</text>
                @if ($confirmingReset)
                    <column class="w-full gap-2 rounded-lg border border-theme-destructive p-3">
                        <text class="text-sm font-semibold text-theme-destructive">{{ __('settings.reset.confirm') }}</text>
                        <row class="w-full gap-2">
                            <button ref="reset-cancel" label="{{ __('app.cancel') }}" variant="ghost" @press="cancelReset" class="flex-1" />
                            <button ref="reset-yes" label="{{ __('settings.reset.yes') }}" variant="destructive" @press="reset" class="flex-1" />
                        </row>
                    </column>
                @else
                    <button ref="reset-ask" label="{{ __('settings.reset.button') }}" variant="ghost" @press="askReset" class="w-full" />
                @endif
            </column>
        </column>
        <column ref="enter-7" class="w-full px-4 pt-3 pb-4" :opacity="TourSpot::opacity($tour, 'about', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'about')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            {{-- About --}}

            <column ref="settings-about" class="w-full rounded-xl bg-theme-surface {{ TourSpot::isLit($tour, 'about') ? 'border-2 border-theme-gold' : 'border border-theme-line' }} p-4 gap-2">
                @include('native.partials.diamond-heading', ['title' => __('settings.sections.about')])
                <text class="text-base font-semibold text-theme-ink">{{ __('app.name') }}</text>
                <text ref="about-version" class="text-sm text-theme-muted">{{ __('settings.about.version', ['version' => $version]) }}</text>
                <text class="text-sm text-theme-primary">{{ __('settings.about.privacy') }}</text>
                <pressable ref="settings-tour" @press="openTour" :press-scale="0.97" a11y-label="{{ __('tour.replay') }}" class="w-full min-h-[48] mt-1 flex-row items-center gap-3 rounded-xl border border-theme-gold px-4">
                    <icon name="custom:compass" :size="20" class="text-theme-gold-ink" />
                    <text class="flex-1 text-base font-semibold text-theme-gold-ink">{{ __('tour.replay') }}</text>
                    <icon name="custom:chevron-right" :size="16" class="text-theme-gold-ink" />
                </pressable>
                <text class="text-sm font-semibold text-theme-ink pt-2">{{ __('settings.about.credits') }}</text>
                <text ref="about-sound-credit" class="text-xs text-theme-muted">{{ __('settings.about.credit_sound', ['credit' => $soundCredit]) }}</text>
                <text class="text-xs text-theme-muted">{{ __('settings.about.credit_adhan') }}</text>
                <text class="text-xs text-theme-muted">{{ __('settings.about.credit_icons') }}</text>
                <text class="text-xs text-theme-muted">{{ __('settings.about.credit_prayer') }}</text>
                <text class="text-xs text-theme-muted">{{ __('settings.about.credit_hijri') }}</text>
                <text class="text-xs text-theme-muted">{{ __('settings.about.credit_fonts') }}</text>
                <row ref="about-maker" class="w-full items-center gap-3 pt-3">
                    <image src="images/ornix-labs.png" alt="{{ __('settings.about.maker_logo') }}" fit="contain" class="w-[44] h-[44]" />
                    <column class="flex-1 gap-0.5">
                        <text class="text-sm font-semibold text-theme-ink">{{ __('settings.about.made_by') }}</text>
                        <text class="text-xs text-theme-muted">{{ __('settings.about.maker_tagline') }}</text>
                    </column>
                </row>
            </column>
        </column>
        @include('native.partials.tour-room')
    </scroll-view>
    @include('native.partials.tour-card')
</column>
