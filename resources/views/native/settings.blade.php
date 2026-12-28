@use('App\Support\Entrance')
@use('App\Support\TourSpot')
@php
    // Every group: its tour spot, the grey label above it, and how its card looks when the tour lights it.
    $enter = fn (string $spot): array => [
        'opacity' => TourSpot::opacity($tour, $spot, Entrance::opacity($entering)),
        'blur' => TourSpot::blur($tour, $spot),
    ];
    $card = fn (string $spot): string => 'w-full rounded-[18] bg-theme-surface overflow-hidden '.(TourSpot::isLit($tour, $spot) ? 'border-2 border-theme-gold' : 'border border-theme-line/60');
@endphp
<column class="relative w-full h-full">
    <scroll-view ref="settings-screen" class="w-full h-full bg-theme-background safe-area-top" :auto-scroll-to="$tourScrollTo" auto-scroll-animated="true">
        @include('native.partials.screen-title', ['title' => $screenTitle])

        {{-- Prayer: times, reminders, the Tahajjud alarm's look, adhkar --}}
        <column ref="enter-0" class="w-full px-4" :opacity="$enter('prayer')['opacity']" :blur="$enter('prayer')['blur']" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.entrance-poll')
            @include('native.partials.settings-label', ['title' => __('settings.sections.prayer')])
            <column ref="settings-prayer" class="{{ $card('prayer') }}">
                @include('native.partials.settings-row', ['ref' => 'open-prayer', 'action' => 'openPrayer', 'icon' => 'map-pin', 'title' => __('prayer.settings_title'), 'sub' => $prayerSummary, 'first' => true])
                @include('native.partials.settings-row', ['ref' => 'open-reminders', 'action' => 'openReminders', 'icon' => 'bell', 'title' => __('reminders.title'), 'sub' => $remindersSummary])
                @include('native.partials.settings-row', ['ref' => 'open-alarm', 'action' => "openChoice('alarm')", 'icon' => 'alarm-clock', 'title' => __('settings.alarm_row'), 'value' => __("alarm.styles.$alarmStyle")])
                @include('native.partials.settings-row', ['ref' => 'open-adhkar', 'action' => 'openAdhkar', 'icon' => 'book-open', 'title' => __('adhkar.title'), 'sub' => __('adhkar.settings_summary')])
            </column>
        </column>

        {{-- Appearance --}}
        <column ref="enter-1" class="w-full px-4" :opacity="$enter('language')['opacity']" :blur="$enter('language')['blur']" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.settings-label', ['title' => __('settings.sections.look')])
            <column ref="settings-language" class="{{ $card('language') }}">
                @include('native.partials.settings-segment', ['ref' => 'settings-language-choice', 'icon' => 'languages', 'title' => __('app.settings.language'), 'first' => true, 'options' => array_map(fn (int $index, string $locale): array => ['ref' => "language-{$locale}", 'action' => "setLanguage({$index})", 'label' => __("app.languages.$locale"), 'selected' => $locale === $current], array_keys($languages), $languages)])
                @include('native.partials.settings-segment', ['ref' => 'settings-theme', 'icon' => 'sun-moon', 'title' => __('settings.theme'), 'hint' => $themeHint, 'options' => array_map(fn (int $index, string $option): array => ['ref' => "theme-{$option}", 'action' => "setTheme({$index})", 'label' => __("settings.themes.$option"), 'selected' => $option === $theme], array_keys($themes), $themes)])
                @if ($theme !== 'light')
                    @include('native.partials.dark-theme-choice')
                @endif
                @include('native.partials.settings-row', ['ref' => 'open-today-style', 'action' => "openChoice('today')", 'icon' => 'layout-dashboard', 'title' => __('app.settings.today_style'), 'value' => __("app.today_styles.$todayStyle")])
                @include('native.partials.settings-row', ['ref' => 'open-tab-style', 'action' => "openChoice('tab')", 'icon' => 'panel-bottom', 'title' => __('app.settings.tab_style'), 'value' => __("app.tab_styles.$tabStyle")])
            </column>
        </column>

        {{-- Sound and feel --}}
        <column ref="enter-2" class="w-full px-4" :opacity="$enter('feel')['opacity']" :blur="$enter('feel')['blur']" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.settings-label', ['title' => __('settings.sections.feel')])
            <column ref="settings-feel" class="{{ $card('feel') }}">
                @include('native.partials.settings-toggle', ['ref' => 'pref-sound', 'action' => 'setSound', 'icon' => 'volume-2', 'title' => __('settings.sound'), 'hint' => __('settings.sound_hint'), 'value' => $sound, 'first' => true])
                @include('native.partials.settings-toggle', ['ref' => 'pref-haptics', 'action' => 'setHaptics', 'icon' => 'vibrate', 'title' => __('settings.haptics'), 'hint' => __('settings.haptics_hint'), 'value' => $haptics, 'first' => false])
                @include('native.partials.settings-toggle', ['ref' => 'pref-reduce-motion', 'action' => 'setReduceMotion', 'icon' => 'wind', 'title' => __('settings.reduce_motion'), 'hint' => __('settings.reduce_motion_hint'), 'value' => $reduceMotion, 'first' => false])
            </column>
        </column>

        {{-- Week start --}}
        <column ref="enter-3" class="w-full px-4" :opacity="$enter('week')['opacity']" :blur="$enter('week')['blur']" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.settings-label', ['title' => __('settings.sections.week')])
            <column ref="settings-week" class="{{ $card('week') }}">
                @include('native.partials.settings-segment', ['ref' => 'settings-week-choice', 'icon' => 'calendar-days', 'title' => __('settings.week_start'), 'hint' => __('settings.week_start_hint'), 'first' => true, 'options' => array_map(fn (int $index, int $day): array => ['ref' => "week-start-{$day}", 'action' => "setWeekStart({$index})", 'label' => __("settings.weekdays_short.$day"), 'selected' => $day === $weekStart], array_keys($weekStarts), $weekStarts)])
            </column>
        </column>

        {{-- Backup and reports --}}
        <column ref="enter-4" class="w-full px-4" :opacity="$enter('data')['opacity']" :blur="$enter('data')['blur']" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.settings-label', ['title' => __('settings.sections.data')])
            <column ref="settings-data" class="{{ $card('data') }}">
                @include('native.partials.settings-row', ['ref' => 'backup-save', 'action' => 'saveBackup', 'icon' => 'hard-drive-download', 'title' => __('settings.backup.save'), 'sub' => __('settings.backup.save_short'), 'first' => true])
                @include('native.partials.settings-row', ['ref' => 'backup-restore', 'action' => 'pickBackup', 'icon' => 'archive-restore', 'title' => __('settings.backup.restore')])
                @include('native.partials.settings-row', ['ref' => 'report-week', 'action' => 'shareWeek', 'icon' => 'file-text', 'title' => __('settings.reports.week_row'), 'sub' => __('settings.reports.pdf')])
                @include('native.partials.settings-row', ['ref' => 'report-month', 'action' => 'shareMonth', 'icon' => 'scroll-text', 'title' => __('settings.reports.month_row'), 'sub' => __('settings.reports.pdf')])
            </column>
            @if ($dataMessage !== '')
                <text ref="data-message" class="w-full px-1 pt-2 text-sm {{ $dataMessageIsError ? 'text-theme-destructive' : 'text-theme-primary' }}">{{ $dataMessage }}</text>
            @endif
        </column>

        {{-- About --}}
        <column ref="enter-5" class="w-full px-4" :opacity="$enter('about')['opacity']" :blur="$enter('about')['blur']" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.settings-label', ['title' => __('settings.sections.about')])
            <column ref="settings-about" class="{{ $card('about') }}">
                @include('native.partials.settings-row', ['ref' => 'settings-tour', 'action' => 'openTour', 'icon' => 'compass', 'title' => __('tour.replay'), 'first' => true])
                @include('native.partials.settings-row', ['ref' => 'open-credits', 'action' => 'openCredits', 'icon' => 'info', 'title' => __('settings.about.credits'), 'sub' => __('settings.about.credits_short')])
                <row ref="about-maker" class="w-full items-center gap-3 px-4 pt-3 pb-2 border-t border-theme-line/60">
                    <image src="images/ornix-labs.png" alt="{{ __('settings.about.maker_logo') }}" fit="contain" class="w-[32] h-[32]" />
                    <column class="flex-1 gap-[2]">
                        <text class="text-base font-medium text-theme-ink">{{ __('app.name') }}</text>
                        <text ref="about-version" class="text-sm text-theme-muted">{{ __('settings.about.version_by', ['version' => $version]) }}</text>
                    </column>
                </row>
                <row class="w-full items-center gap-2 pl-[60] pr-4 pb-4">
                    <icon name="custom:shield-check" :size="15" class="text-theme-muted" />
                    <text class="flex-1 text-sm text-theme-muted">{{ __('settings.about.privacy') }}</text>
                </row>
            </column>
        </column>

        {{-- Start over --}}
        <column ref="enter-6" class="w-full px-4 pb-6" :opacity="$enter('reset')['opacity']" :blur="$enter('reset')['blur']" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.settings-label', ['title' => __('settings.sections.reset')])
            <column ref="settings-reset" class="{{ $card('reset') }}">
                @include('native.partials.settings-row', ['ref' => 'reset-ask', 'action' => 'askReset', 'icon' => 'trash-2', 'title' => __('settings.reset.row'), 'first' => true, 'danger' => true])
            </column>
        </column>
        @include('native.partials.tour-room')
    </scroll-view>
    @include('native.partials.tour-card')

    {{-- Erasing everything asks first, with a way to save a backup before --}}
    <bottom-sheet ref="reset-sheet" :visible="$confirmingReset" detents="fit" @dismiss="cancelReset">
        @if ($confirmingReset)
            <column class="w-full items-center gap-3 px-5 pb-6">
                <column class="w-[48] h-[48] rounded-full items-center justify-center bg-theme-destructive/15">
                    <icon name="custom:trash-2" :size="22" class="text-theme-destructive" />
                </column>
                <text class="text-xl font-semibold text-theme-ink text-center">{{ __('settings.reset.sheet_title') }}</text>
                <text class="text-sm text-theme-muted text-center">{{ __('settings.reset.hint') }} {{ __('settings.reset.undoable') }}</text>
                @include('native.partials.outline-button', ['ref' => 'reset-backup-first', 'action' => 'saveBackup', 'label' => __('settings.reset.backup_first'), 'icon' => 'hard-drive-download'])
                <button ref="reset-yes" label="{{ __('settings.reset.yes') }}" variant="destructive" @press="reset" class="w-full" />
                <button ref="reset-cancel" label="{{ __('app.cancel') }}" variant="ghost" @press="cancelReset" class="w-full" />
            </column>
        @endif
    </bottom-sheet>

    {{-- Restoring replaces everything, so it asks first too --}}
    <bottom-sheet ref="restore-sheet" :visible="$restorePath !== ''" detents="fit" @dismiss="cancelRestore">
        @if ($restorePath !== '')
            <column ref="restore-confirm" class="w-full items-center gap-3 px-5 pb-6">
                <column class="w-[48] h-[48] rounded-full items-center justify-center bg-theme-surface-variant">
                    <icon name="custom:archive-restore" :size="22" class="text-theme-gold-ink" />
                </column>
                <text class="text-xl font-semibold text-theme-ink text-center">{{ __('settings.backup.restore_title') }}</text>
                <text class="text-sm text-theme-muted text-center">{{ __('settings.backup.restore_confirm', ['name' => $restoreName]) }}</text>
                <button ref="restore-yes" label="{{ __('settings.backup.restore_yes') }}" variant="primary" @press="confirmRestore" class="w-full" />
                <button ref="restore-cancel" label="{{ __('settings.backup.cancel') }}" variant="ghost" @press="cancelRestore" class="w-full" />
            </column>
        @endif
    </bottom-sheet>
</column>
