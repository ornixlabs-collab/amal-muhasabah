{{--
    The five prayers in a row: time, tick and (below) whether in congregation.
    Amal the user added to the fard prayers follow as rows.
    Params: salah (see Today::salahRow()), fard, ownFard, titled.
--}}
@use('App\Support\AmalIcon')
@use('App\Support\BanglaNumber')
@use('App\Support\DateText')
@use('App\Support\Motion')
<column ref="salah-card" class="w-full rounded-2xl bg-theme-surface border border-theme-line px-2 pt-4 pb-2">
    @if ($titled)
        <row class="w-full items-center gap-2 px-2 pb-3">
            <icon name="{{ AmalIcon::forCategory(\App\Enums\AmalCategory::FardSalah) }}" :size="21" class="text-theme-primary" />
            <text class="flex-1 text-lg font-bold text-theme-primary">{{ __('amal.categories.fard_salah') }}</text>
            @if ($fard)
                <text class="text-sm font-semibold text-theme-gold-ink">{{ BanglaNumber::fraction($fard->doneCount(), $fard->total()) }}</text>
            @endif
        </row>
    @endif

    <row class="w-full items-start">
        @foreach ($salah as $prayerOfDay)
            @php
                $entry = $prayerOfDay['entry'];
                $popMs = Motion::ms('check_pop');
                $done = $entry?->isDone ?? false;
                $isNext = $prayerOfDay['isNext'];
                $time = DateText::time($prayerOfDay['time']);
                $disc = $done ? 'bg-theme-cat-fard-salah border-theme-cat-fard-salah' : ($isNext ? 'bg-theme-cat-sunnah-salah-tint border-theme-gold' : 'bg-theme-tint border-theme-tint');
                $ink = $done ? 'text-theme-surface' : ($isNext ? 'text-theme-gold-ink' : 'text-theme-muted');
            @endphp
            <column class="flex-1 items-center">
                @if ($entry)
                    <pressable
                        ref="amal-{{ $entry->item->id }}"
                        @press="toggle({{ $entry->item->id }})"
                        :press-scale="0.92"
                        a11y-label="{{ $prayerOfDay['label'] }}, {{ $time }}, {{ $done ? __('amal.today.state_done') : __('amal.today.state_not_done') }}"
                        a11y-hint="{{ $done ? __('amal.today.mark_undone') : __('amal.today.mark_done') }}"
                        class="w-full items-center gap-1"
                    >
                        @include('native.today.salah-disc')
                    </pressable>
                @else
                    <column class="w-full items-center gap-1 opacity-70">
                        @include('native.today.salah-disc')
                    </column>
                @endif
                @if ($entry?->item->tag)
                    <pressable
                        ref="amal-{{ $entry->item->id }}-tag"
                        @press="toggleTag({{ $entry->item->id }})"
                        :press-scale="0.92"
                        a11y-label="{{ $prayerOfDay['label'] }}: {{ $entry->item->tag }}, {{ $entry->isTagged() ? __('amal.today.state_on') : __('amal.today.state_off') }}"
                        class="w-[48] h-[44] items-center justify-center"
                    >
                        <column class="w-[38] h-[26] items-center justify-center rounded-full border {{ $entry->isTagged() ? 'bg-theme-gold-light border-theme-gold' : 'border-theme-line' }}">
                            <icon name="custom:users-round" :size="16" class="{{ $entry->isTagged() ? 'text-[#1D2A25]' : 'text-theme-muted' }}" />
                        </column>
                    </pressable>
                @endif
            </column>
        @endforeach
    </row>

    @if ($ownFard !== [])
        <column class="w-full px-2 pt-2">
            @foreach ($ownFard as $entry)
                @include('native.today.amal-row', ['entry' => $entry])
            @endforeach
        </column>
    @endif
</column>
