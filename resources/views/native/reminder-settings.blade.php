@use('App\Support\BanglaNumber')
@use('App\Support\Entrance')
<scroll-view ref="reminder-settings" class="w-full h-full bg-theme-background">
    <column ref="enter-0" class="w-full p-4 gap-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @include('native.partials.entrance-poll')
        @if ($awaitingPermission)
            <column native:poll="1s" class="w-0 h-0" />
        @endif

        {{-- What Android still needs to allow --}}
        <column ref="reminder-permissions" class="w-full rounded-xl border p-4 gap-3 {{ $needsAttention ? 'bg-theme-gold/10 border-theme-gold' : 'bg-theme-surface border-theme-line' }}">
            @include('native.partials.diamond-heading', ['title' => __('reminders.permissions.title')])
            @if (! $needsAttention)
                <text ref="reminder-permissions-ok" class="text-sm text-theme-primary">{{ __('reminders.permissions.all_good') }}</text>
            @endif
            @foreach ($checks as $checkIndex => $check)
                @if (! $status[$check])
                    <column ref="permission-{{ $check }}" class="w-full gap-2">
                        <text class="text-base font-semibold text-theme-ink">{{ __("reminders.permissions.$check") }}</text>
                        <text class="text-sm text-theme-muted">{{ __("reminders.permissions.{$check}_hint") }}</text>
                        @if ($check === 'notifications')
                            <row class="w-full gap-2">
                                <button ref="permission-allow" label="{{ __('reminders.permissions.allow') }}" variant="primary" @press="allowNotifications" class="flex-1" />
                                <button ref="permission-open-notifications" label="{{ __('reminders.permissions.open_settings') }}" variant="secondary" @press="openSystem(0)" class="flex-1" />
                            </row>
                        @else
                            <button ref="permission-open-{{ $check }}" label="{{ __('reminders.permissions.open_settings') }}" variant="secondary" @press="openSystem({{ $checkIndex }})" class="w-full" />
                        @endif
                    </column>
                @endif
            @endforeach
        </column>

        {{-- Prayers --}}
        <column ref="reminder-section-prayers" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
            @include('native.partials.diamond-heading', ['title' => __('reminders.sections.prayers')])
            @foreach ($prayers as $reminder)
                @include('native.partials.reminder-row', [
                    'name' => __('prayer.names.'.$reminder->prayer()),
                    'hint' => null,
                    'first' => $loop->first,
                    'controls' => 'offset',
                ])
            @endforeach
            @include('native.partials.settings-toggle', ['ref' => 'reminder-adhan', 'action' => 'setAdhan', 'title' => __('reminders.adhan.title'), 'hint' => __('reminders.adhan.hint'), 'value' => $adhan, 'first' => false])
            <row class="w-full gap-2">
                @foreach ($adhans as $index => $sound)
                    @include('native.partials.listen-button', ['ref' => "adhan-play-{$sound}", 'action' => "toggleAdhan({$index})", 'label' => __("reminders.adhan.listen.$sound"), 'playing' => $playingAdhan === $sound])
                @endforeach
            </row>
            @if ($adhanFailed)
                <text ref="adhan-failed" class="text-sm text-theme-destructive">{{ __('reminders.adhan.failed') }}</text>
            @endif
        </column>

        {{-- Tahajjud alarm --}}
        @if ($tahajjud)
            <column ref="reminder-section-tahajjud" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
                @include('native.partials.diamond-heading', ['title' => __('reminders.sections.tahajjud')])
                @include('native.partials.reminder-row', [
                    'reminder' => $tahajjud,
                    'name' => __('reminders.names.tahajjud'),
                    'hint' => __('reminders.tahajjud_hint'),
                    'first' => true,
                    'controls' => null,
                ])
                @if ($tahajjud->enabled)
                    <text class="text-sm font-semibold text-theme-ink">{{ __('reminders.tahajjud_mode') }}</text>
                    <row class="w-full gap-2">
                        @foreach (['auto', 'fixed'] as $index => $mode)
                            @include('native.partials.choice-button', [
                                'ref' => "tahajjud-mode-{$mode}",
                                'action' => "setTahajjudMode({$index})",
                                'label' => __("reminders.tahajjud_modes.$mode"),
                                'selected' => ($tahajjud->mode ?? 'auto') === $mode,
                            ])
                        @endforeach
                    </row>
                    @if ($tahajjud->mode === 'fixed')
                        <date-picker
                            ref="reminder-time-tahajjud"
                            mode="time"
                            value="{{ $tahajjud->time }}"
                            label="{{ __('reminders.time') }}"
                            confirm-label="{{ __('app.save') }}"
                            cancel-label="{{ __('app.cancel') }}"
                            @change="setTime({{ $tahajjud->id }})"
                            class="w-full"
                        />
                    @endif
                    @if ($tahajjudNext)
                        <text ref="tahajjud-next" class="text-sm text-theme-primary">{{ $tahajjudNext }}</text>
                    @endif
                @endif
            </column>
        @endif

        {{-- Daily --}}
        <column ref="reminder-section-daily" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
            @include('native.partials.diamond-heading', ['title' => __('reminders.sections.daily')])
            @foreach ($daily as $reminder)
                @php($isAdhkar = in_array($reminder->key, ['morning_adhkar', 'evening_adhkar'], true))
                @include('native.partials.reminder-row', [
                    'name' => __('reminders.names.'.$reminder->key),
                    'hint' => $isAdhkar
                        ? __('reminders.hints.'.$reminder->key, ['m' => BanglaNumber::digits($reminder->offset_minutes)])
                        : (__('reminders.hints')[$reminder->key] ?? null),
                    'first' => $loop->first,
                    'controls' => $isAdhkar ? 'offset' : 'time',
                ])
            @endforeach
        </column>

        {{-- Fasting and weekly --}}
        <column ref="reminder-section-fasting" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
            @include('native.partials.diamond-heading', ['title' => __('reminders.sections.fasting')])
            @foreach ($fasting as $reminder)
                @include('native.partials.reminder-row', [
                    'name' => __('reminders.names.'.$reminder->key),
                    'hint' => __('reminders.hints')[$reminder->key] ?? null,
                    'first' => $loop->first,
                    'controls' => 'time',
                ])
            @endforeach
        </column>

        {{-- Friday (Jumu'ah) --}}
        @if ($jumuahOn && $jumuah->isNotEmpty())
            <column ref="reminder-section-jumuah" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
                @include('native.partials.diamond-heading', ['title' => __('reminders.sections.jumuah')])
                @foreach ($jumuah as $reminder)
                    @include('native.partials.reminder-row', [
                        'name' => __('reminders.names.'.$reminder->key),
                        'hint' => __('reminders.hints.'.$reminder->key),
                        'first' => $loop->first,
                        'controls' => $reminder->kind->hasClockTime() ? 'time' : 'offset',
                    ])
                @endforeach
            </column>
        @endif

        {{-- Custom reminders --}}
        <column ref="reminder-section-custom" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
            @include('native.partials.diamond-heading', ['title' => __('reminders.sections.custom')])
            @forelse ($custom as $reminder)
                <column class="w-full gap-2">
                    @include('native.partials.reminder-row', [
                        'name' => $reminder->amalItem?->name ?? '',
                        'hint' => null,
                        'first' => $loop->first,
                        'controls' => 'time',
                    ])
                    <pressable ref="custom-delete-{{ $reminder->id }}" @press="deleteCustom({{ $reminder->id }})" :press-scale="0.96" a11y-label="{{ __('reminders.custom_delete') }}" class="self-end px-3 py-2">
                        <text class="text-sm text-theme-destructive">{{ __('reminders.custom_delete') }}</text>
                    </pressable>
                </column>
            @empty
                <text class="text-sm text-theme-muted">{{ __('reminders.custom_empty') }}</text>
            @endforelse
            <select
                ref="custom-add"
                :options="$amalOptions"
                value=""
                label="{{ __('reminders.custom_add') }}"
                placeholder="{{ __('reminders.custom_choose') }}"
                @change="addCustom"
            />
        </column>
    </column>
</scroll-view>
