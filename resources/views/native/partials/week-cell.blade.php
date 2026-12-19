@use('App\Enums\WeekCell')
@use('App\Icons\Ios')
@use('App\Icons\Android')
@php
    $key = $day->date->toDateString();
    $label = __('week.cell_a11y', [
        'name' => $row->item->name,
        'day' => \App\Support\DateText::weekday($day->date),
        'state' => __('week.cells.'.$cell->value),
    ]);
    $column = 'w-[38] h-[44] items-center justify-center'.($day->isToday ? ' bg-theme-gold/10' : '');
@endphp
@if ($cell->isTappable())
    <pressable
        ref="cell-{{ $row->item->id }}-{{ $key }}"
        @press="toggleCell({{ $row->item->id }}, {{ $offset }})"
        :press-scale="0.85"
        a11y-label="{{ $label }}"
        class="{{ $column }}"
    >
        @switch ($cell)
            @case (WeekCell::Done)
                <column class="w-[26] h-[26] items-center justify-center rounded-full bg-theme-primary">
                    <icon :ios="Ios::Checkmark" :android="Android::Check" :size="15" class="text-theme-on-primary" />
                </column>
                @break
            @case (WeekCell::Covered)
                <column class="w-[26] h-[26] rounded-full border-2 border-theme-gold bg-theme-gold/20" />
                @break
            @case (WeekCell::Open)
                <column class="w-[26] h-[26] rounded-full border border-theme-gold" />
                @break
            @default
                <column class="w-[26] h-[26] rounded-full border border-theme-outline" />
        @endswitch
    </pressable>
@else
    <column class="{{ $column }}" a11y-label="{{ $label }}">
        @if ($cell === WeekCell::Off)
            <rect :width="6" :height="6" rotate="45" class="bg-theme-line" />
        @endif
    </column>
@endif
