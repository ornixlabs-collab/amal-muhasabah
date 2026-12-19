{{--
    One reminder: its name, when it rings, and an on/off switch; the
    controls for its time appear below while it is on.
    Params: reminder, name, hint (optional), first (bool), plus the slot
    controls via $controls ('offset' | 'time' | null).
--}}
<column ref="reminder-{{ $reminder->key }}" class="w-full gap-2 {{ $first ? '' : 'border-t border-theme-line/50 pt-2' }}">
    <row class="w-full items-center min-h-[48] gap-3">
        <column class="flex-1 gap-[2]">
            <text class="text-base text-theme-ink">{{ $name }}</text>
            @if (! empty($hint))
                <text class="text-xs text-theme-muted">{{ $hint }}</text>
            @endif
        </column>
        <toggle
            ref="reminder-toggle-{{ $reminder->key }}"
            :value="$reminder->enabled"
            @change="setEnabled({{ $reminder->id }})"
            a11y-label="{{ $name }}"
        />
    </row>
    @if ($reminder->enabled && $controls === 'offset')
        <select
            ref="reminder-offset-{{ $reminder->key }}"
            :options="$offsetOptions($reminder)"
            value="{{ $offsetLabel($reminder) }}"
            label="{{ __('reminders.offset') }}"
            @change="setOffset({{ $reminder->id }})"
        />
    @elseif ($reminder->enabled && $controls === 'time')
        <date-picker
            ref="reminder-time-{{ $reminder->key }}"
            mode="time"
            value="{{ $reminder->time }}"
            label="{{ __('reminders.time') }}"
            confirm-label="{{ __('app.save') }}"
            cancel-label="{{ __('app.cancel') }}"
            @change="setTime({{ $reminder->id }})"
            class="w-full"
        />
    @endif
</column>
