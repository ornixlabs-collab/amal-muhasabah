@use('App\Enums\GoalStatus')
@use('App\Support\BanglaNumber')
@use('App\Support\DateText')
@php
    $range = $goal->end_date ? DateText::range($goal->start_date, $goal->end_date) : DateText::day($goal->start_date);
    $details = array_filter([
        $goal->category?->label(),
        $range,
        $goal->durationDays() ? __('goals.duration', ['days' => BanglaNumber::digits($goal->durationDays())]) : null,
    ]);
    $isDone = $goal->status === GoalStatus::Done;
@endphp
<pressable
    ref="goal-{{ $goal->id }}"
    @press="openGoal({{ $goal->id }})"
    :press-scale="0.98"
    a11y-label="{{ $goal->title }}, {{ $goal->status->label() }}, {{ BanglaNumber::digits($goal->progress) }}%"
    class="w-full rounded-xl bg-theme-surface border {{ $isDone ? 'border-theme-gold' : 'border-theme-line' }} p-4 gap-2"
>
    <row class="w-full items-start gap-2">
        <text class="flex-1 text-base font-semibold text-theme-ink">{{ $goal->title }}</text>
        <column class="rounded-full px-2 py-1 {{ $isDone ? 'bg-theme-gold-light' : 'border border-theme-line' }}">
            <text class="text-xs {{ $isDone ? 'text-[#0D4A3A]' : 'text-theme-muted' }}">{{ $goal->status->label() }}</text>
        </column>
    </row>
    <text class="text-xs text-theme-muted">{{ implode(' · ', $details) }}</text>
    <row class="w-full items-center gap-2">
        <progress-bar :value="$goal->progress / 100" class="flex-1" />
        <text class="text-xs font-semibold text-theme-primary">{{ BanglaNumber::digits($goal->progress) }}%</text>
    </row>
</pressable>
