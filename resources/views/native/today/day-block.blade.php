{{--
    One stretch of the timeline: what is left as rows, what is done as small
    chips (tap to undo). Params: block (DayBlock).
--}}
@use('App\Support\AmalIcon')
@use('App\Support\DateText')
@use('App\Support\Motion')
@php
    $reached = $block->hasBegun;
    $node = $reached ? 'bg-theme-cat-fard-salah border-theme-cat-fard-salah' : ($block->isNext ? 'bg-theme-cat-sunnah-salah-tint border-theme-gold' : 'bg-theme-surface border-theme-line');
    $ink = $reached ? 'text-theme-surface' : ($block->isNext ? 'text-theme-gold-ink' : 'text-theme-muted');
    $shown = $block->prayer === null ? null : app(\App\Services\JumuahService::class)->prayerName($block->prayer, $block->time);
    $title = $shown === null ? __('amal.today.any_time') : __('prayer.names.'.$shown);
@endphp
<row ref="block-{{ $block->prayer ?? 'any' }}" class="relative w-full items-start gap-3">
    @if ($block->prayer !== null)
        <column ref="line-{{ $block->prayer }}" class="absolute top-[44] bottom-0 left-[21] w-[2] {{ $reached && ! $block->isNow ? 'bg-theme-cat-fard-salah' : 'bg-theme-line' }}" />
    @endif
    <column class="w-[44] h-[44] items-center justify-center rounded-full border-2 {{ $node }}">
        <icon name="{{ $block->prayer === null ? 'custom:infinity' : AmalIcon::forPrayer($shown) }}" :size="22" class="{{ $ink }}" />
    </column>
    <column class="flex-1 gap-2 pb-5">
        <row class="w-full min-h-[44] items-center gap-2">
            <text class="flex-1 text-lg font-bold {{ $block->isNext ? 'text-theme-gold-ink' : 'text-theme-primary' }}">{{ $title }}</text>
            @if ($block->isNow || $block->isNext)
                <column class="rounded-full px-3 py-[3] {{ $block->isNow ? 'bg-theme-cat-fard-salah-tint' : 'bg-theme-cat-sunnah-salah-tint' }}">
                    <text class="text-xs font-semibold {{ $block->isNow ? 'text-theme-primary' : 'text-theme-cat-sunnah-salah' }}">{{ $block->isNow ? __('amal.today.now') : __('amal.today.next') }}</text>
                </column>
            @endif
            @if ($block->time)
                <text ref="prayer-time-{{ $block->prayer }}" class="text-sm text-theme-muted">{{ DateText::time($block->time) }}</text>
            @endif
        </row>
        @if ($block->entries !== [])
            <amal-glide :moving="! Motion::reduced()" class="w-full">
                @if ($block->todo() !== [])
                    <column class="w-full rounded-2xl bg-theme-surface border border-theme-line px-3 py-1">
                        @foreach ($block->todo() as $entry)
                            @include('native.today.amal-row', ['entry' => $entry])
                        @endforeach
                    </column>
                @endif
                @if ($block->finished() !== [])
                    <row class="w-full flex-wrap gap-2 pt-1">
                        @foreach ($block->finished() as $entry)
                            <pressable
                                ref="amal-{{ $entry->item->id }}"
                                native:key="chip-{{ $entry->item->id }}"
                                @press="toggle({{ $entry->item->id }})"
                                :press-scale="0.95"
                                a11y-label="{{ $entry->item->name }}, {{ __('amal.today.state_done') }}"
                                a11y-hint="{{ __('amal.today.mark_undone') }}"
                                class="h-[44] justify-center"
                            >
                                <row class="h-[34] items-center gap-2 rounded-full bg-theme-cat-fard-salah-tint pl-2 pr-3">
                                    <icon name="custom:check" :size="16" class="text-theme-cat-fard-salah" />
                                    <text class="text-sm text-theme-cat-fard-salah">{{ $entry->item->name }}</text>
                                </row>
                            </pressable>
                        @endforeach
                    </row>
                @endif
            </amal-glide>
        @endif
    </column>
</row>
