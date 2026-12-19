{{-- One bar per category, as wide as its share of the day. Params: progress, groups. --}}
@use('App\Data\ChecklistGroup')
@use('App\Support\AmalIcon')
@use('App\Support\BanglaNumber')
@use('App\Support\Motion')
@use('App\Support\Palette')
@php
    $parts = implode(';', array_map(fn (ChecklistGroup $group): string => implode(':', [
        $group->total(),
        round($group->doneCount() / max(1, $group->total()), 3),
        Palette::pair($group->category->color()),
        Palette::pair($group->category->color().'-tint'),
    ]), $groups));
@endphp
<column
    ref="progress-card"
    a11y-label="{{ __('amal.today.progress_a11y', ['done' => BanglaNumber::digits($progress->done), 'total' => BanglaNumber::digits($progress->total)]) }}"
    class="w-full gap-2 rounded-2xl bg-theme-surface border border-theme-line p-4"
>
    <row class="w-full items-center gap-2 pb-1">
        <text class="flex-1 text-lg font-bold text-theme-primary">{{ __('amal.today.progress_label') }}</text>
        <text class="text-sm text-theme-muted">{{ BanglaNumber::fraction($progress->done, $progress->total) }}</text>
        <text ref="progress-percent" class="text-xl font-bold text-theme-primary">{{ BanglaNumber::percent($progress->ratio()) }}</text>
    </row>
    <amal-bars ref="progress-bars" parts="{{ $parts }}" :moving="! Motion::reduced()" class="w-full h-[10]" />
    <row class="w-full gap-1">
        @foreach ($groups as $group)
            <column :flexGrow="$group->total()" class="items-center">
                <icon name="{{ AmalIcon::forCategory($group->category) }}" :size="20" class="text-theme-{{ $group->category->color() }}" />
            </column>
        @endforeach
    </row>
</column>
