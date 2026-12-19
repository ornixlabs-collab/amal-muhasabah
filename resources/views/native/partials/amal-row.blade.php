@use('App\Icons\Ios')
@use('App\Icons\Android')
@use('App\Support\BanglaNumber')
@use('App\Support\Motion')
@php
    $item = $entry->item;
    $done = $entry->isDone;
    $state = $done ? __('amal.today.state_done') : __('amal.today.state_not_done');
    $rowLabel = $item->isCounter()
        ? "{$item->name}, ".trim(BanglaNumber::fraction($entry->count(), $item->target_count).' '.$item->unit).", {$state}"
        : "{$item->name}, {$state}";
@endphp
<row
    ref="amal-row-{{ $item->id }}"
    :animate-duration="Motion::ms('check_pop')"
    class="w-full items-center gap-2 rounded-lg px-2 py-[6] {{ $done ? 'bg-theme-gold/15' : '' }}"
>
    <pressable
        ref="amal-{{ $item->id }}"
        @press="toggle({{ $item->id }})"
        :press-scale="0.97"
        a11y-label="{{ $rowLabel }}"
        a11y-hint="{{ $done ? __('amal.today.mark_undone') : __('amal.today.mark_done') }}"
        class="flex-1 min-h-[48]"
    >
        <row class="w-full items-center gap-3">
            @include('native.partials.check-mark', ['done' => $done])
            <column class="flex-1 gap-[2]">
                <text class="text-base text-theme-ink">{{ $item->name }}</text>
                @if ($item->isCounter())
                    <text class="text-xs text-theme-muted">{{ BanglaNumber::fraction($entry->count(), $item->target_count) }} {{ $item->unit }}</text>
                    <progress-bar :value="$entry->counterRatio()" class="w-full mt-1" />
                @elseif ($entry->doneOnAnotherDay)
                    <text class="text-xs text-theme-gold-ink">{{ __('amal.today.this_week') }}</text>
                @elseif ($item->note)
                    <text class="text-xs text-theme-muted">{{ $item->note }}</text>
                @endif
            </column>
        </row>
    </pressable>

    @if ($item->tag)
        <pressable
            ref="amal-{{ $item->id }}-tag"
            @press="toggleTag({{ $item->id }})"
            :press-scale="0.92"
            a11y-label="{{ $item->name }}: {{ $item->tag }}, {{ $entry->isTagged() ? __('amal.today.state_on') : __('amal.today.state_off') }}"
            class="min-h-[36] justify-center rounded-full border border-theme-gold px-3 {{ $entry->isTagged() ? 'bg-theme-gold' : '' }}"
        >
            <text class="text-xs {{ $entry->isTagged() ? 'text-theme-ink font-semibold' : 'text-theme-gold-ink' }}">{{ $item->tag }}</text>
        </pressable>
    @endif

    @if ($item->isCounter())
        <pressable
            ref="amal-{{ $item->id }}-plus"
            @press="increment({{ $item->id }})"
            @longPress="resetCount({{ $item->id }})"
            :press-scale="0.85"
            a11y-label="{{ $item->name }}: {{ __('amal.today.add_one') }}"
            a11y-hint="{{ __('amal.today.reset') }}"
            class="w-[44] h-[44] items-center justify-center rounded-full bg-theme-primary"
        >
            <icon :ios="Ios::Plus" :android="Android::Add" :size="22" class="text-theme-on-primary" />
        </pressable>
    @endif
</row>
