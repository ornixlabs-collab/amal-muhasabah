{{-- Params: entry. --}}
@use('App\Support\AmalIcon')
@use('App\Support\BanglaNumber')
@use('App\Support\Motion')
@use('App\Support\Palette')
@php
    $item = $entry->item;
    $done = $entry->isDone;
    $color = $item->category->color();
    $state = $done ? __('amal.today.state_done') : __('amal.today.state_not_done');
    $rowLabel = $item->isCounter()
        ? "{$item->name}, ".trim(BanglaNumber::fraction($entry->count(), $item->target_count).' '.$item->unit).", {$state}"
        : "{$item->name}, {$state}";
@endphp
<row ref="amal-row-{{ $item->id }}" native:key="amal-row-{{ $item->id }}" class="w-full items-center gap-2">
    <pressable
        ref="amal-{{ $item->id }}"
        @press="toggle({{ $item->id }})"
        :press-scale="0.97"
        a11y-label="{{ $rowLabel }}"
        a11y-hint="{{ $done ? __('amal.today.mark_undone') : __('amal.today.mark_done') }}"
        class="flex-1 min-h-[58] justify-center"
    >
        <row class="w-full items-center gap-3 py-[7]">
            @include('native.today.icon-tile', ['icon' => AmalIcon::forItem($item), 'color' => $color, 'filled' => $done])
            <column class="flex-1 gap-[2]">
                <text class="text-base {{ $done ? 'text-theme-muted' : 'text-theme-ink' }}">{{ $item->name }}</text>
                @if ($item->isCounter())
                    <text class="text-xs text-theme-muted">{{ BanglaNumber::fraction($entry->count(), $item->target_count) }} {{ $item->unit }}</text>
                    <amal-bars parts="1:{{ round($entry->counterRatio(), 3) }}:{{ Palette::pair($color) }}:{{ Palette::pair('line') }}" :moving="! Motion::reduced()" class="w-full h-[5]" />
                @elseif ($entry->doneOnAnotherDay)
                    <text class="text-xs text-theme-gold-ink">{{ __('amal.today.this_week') }}</text>
                @elseif ($item->note)
                    <text class="text-xs text-theme-muted">{{ $item->note }}</text>
                @endif
            </column>
            <amal-check
                :on="$done"
                color="{{ Palette::pair('primary') }}"
                mark="{{ Palette::pair('on-primary') }}"
                outline="{{ Palette::pair('gold') }}"
                :moving="! Motion::reduced()"
                class="w-[28] h-[28]"
            />
        </row>
    </pressable>

    @if (in_array($item->key, ['morning_adhkar', 'evening_adhkar'], true))
        <pressable
            ref="amal-{{ $item->id }}-adhkar"
            @press="openAdhkar('{{ $item->key }}')"
            :press-scale="0.92"
            a11y-label="{{ $item->name }}: {{ __('adhkar.open') }}"
            class="w-[44] h-[44] items-center justify-center rounded-full border border-theme-gold"
        >
            <icon name="custom:book-open-text" :size="20" class="text-theme-gold-ink" />
        </pressable>
    @endif

    @if ($item->tag)
        <pressable
            ref="amal-{{ $item->id }}-tag"
            @press="toggleTag({{ $item->id }})"
            :press-scale="0.92"
            a11y-label="{{ $item->name }}: {{ $item->tag }}, {{ $entry->isTagged() ? __('amal.today.state_on') : __('amal.today.state_off') }}"
            class="min-h-[40] justify-center rounded-full border border-theme-gold px-3 {{ $entry->isTagged() ? 'bg-theme-gold-light' : '' }}"
        >
            <text class="text-xs {{ $entry->isTagged() ? 'text-[#1D2A25] font-semibold' : 'text-theme-gold-ink' }}">{{ $item->tag }}</text>
        </pressable>
    @endif

    @if ($item->isCounter())
        <pressable
            ref="amal-{{ $item->id }}-plus"
            @press="increment({{ $item->id }})"
            @longPress="resetCount({{ $item->id }})"
            :press-scale="0.88"
            a11y-label="{{ $item->name }}: {{ __('amal.today.add_one') }}"
            a11y-hint="{{ __('amal.today.reset') }}"
            class="w-[44] h-[44] items-center justify-center rounded-full border border-theme-gold"
        >
            <icon name="custom:plus" :size="20" class="text-theme-gold-ink" />
        </pressable>
    @endif
</row>
