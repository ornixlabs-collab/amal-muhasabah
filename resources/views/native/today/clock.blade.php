{{--
    The time now: "রাত ১২:০৮ মিনিট", the part of the day and the minutes
    word smaller beside the large time. Asks for the next redraw when the
    minute changes, which also moves the countdown and the sky. Today only.
    (native:poll takes only fixed intervals; native-poll is what it becomes.)
    Params: class (the large time), tone (size and colour of the side words),
    align (row alignment, default start), alarm (the sky header: the clock turns
    red in a strict prohibited window and the header shows its own notice).
--}}
@use('App\Support\DateText')
@php($clock = DateText::clock(now()))
@php($prohibited = app(\App\Services\ProhibitedTimeService::class)->at(\Carbon\CarbonImmutable::now()))
@php($red = ! empty($alarm) && $prohibited !== null && $prohibited->isStrict())
@php($class = $red ? str_replace('text-theme-on-header', 'text-[#FF7466]', $class) : $class)
@php($tone = $red ? 'text-lg text-[#FFB3A8]' : ($tone ?? null))
@php($jumuah = app(\App\Services\JumuahService::class))
@php($jumuahNow = \Carbon\CarbonImmutable::now())
@if ($jumuah->isJumuahAt($jumuahNow))
    @php($part = $jumuah->partAt($jumuahNow))
    @php($badge = $jumuah->labelAt($jumuahNow).($part ? ' · '.$part['label'] : ''))
    <row ref="today-jumuah" class="w-full pb-2 {{ $align ?? '' }}">
        <row a11y-label="{{ $badge }}" class="items-center gap-2 rounded-full px-3 py-[4] bg-theme-gold border border-theme-gold-light">
            <icon name="custom:star" :size="13" class="text-theme-header" />
            <text class="text-xs font-bold text-theme-header">{{ $badge }}</text>
        </row>
    </row>
@endif
<column :native-poll="DateText::untilNextMinute(now())" class="w-0 h-0" />
<row a11y-label="{{ __('amal.today.clock', ['time' => trim($clock['period'].' '.$clock['time'].' '.$clock['suffix'])]) }}" class="items-end gap-[6] {{ $align ?? '' }}">
    @if ($clock['period'] !== '')
        <text ref="today-clock-period" class="font-semibold mb-[5] {{ $tone ?? 'text-lg' }}">{{ $clock['period'] }}</text>
    @endif
    <text ref="today-clock" class="{{ $class }}">{{ $clock['time'] }}</text>
    @if ($clock['suffix'] !== '')
        <text ref="today-clock-suffix" class="font-semibold mb-[5] {{ $tone ?? 'text-lg' }}">{{ $clock['suffix'] }}</text>
    @endif
</row>
@if ($prohibited !== null && empty($alarm))
    @php($onDark = str_contains($tone ?? '', 'gold-light'))
    @php($ink = $onDark ? 'text-theme-gold-light' : 'text-theme-gold-ink')
    <row ref="today-prohibited" class="w-full pt-2 {{ $align ?? '' }}">
        <row
            a11y-label="{{ $prohibited->title().', '.$prohibited->detail() }}"
            class="items-center gap-2 rounded-full px-3 py-[6] border border-theme-gold/40 {{ $onDark ? 'bg-theme-gold/15' : 'bg-theme-gold/10' }}"
        >
            <icon name="custom:{{ ['zawal' => 'sun', 'sunset' => 'sunset', 'after_asr' => 'sunset'][$prohibited->kind] ?? 'sunrise' }}" :size="16" class="{{ $ink }}" />
            <column class="gap-0">
                <text class="text-xs font-semibold {{ $ink }}">{{ $prohibited->title() }}</text>
                <text class="text-xs {{ $ink }}">{{ $prohibited->detail() }}</text>
            </column>
        </row>
    </row>
@endif
