{{-- Params: group, expanded. --}}
@use('App\Support\AmalIcon')
@use('App\Support\BanglaNumber')
<accordion
    ref="group-{{ $group->category->value }}"
    native:key="group-{{ $group->category->value }}"
    :expanded="$expanded"
    a11y-label="{{ $group->category->label() }}"
    class="w-full rounded-2xl bg-theme-surface border border-theme-line px-3 py-2"
>
    <accordion-header>
        <row class="items-center gap-3 py-1">
            @include('native.today.icon-tile', ['icon' => AmalIcon::forCategory($group->category), 'color' => $group->category->color(), 'filled' => $group->isComplete()])
            <text class="flex-1 text-lg font-bold text-theme-primary">{{ $group->category->label() }}</text>
            <text class="text-sm {{ $group->isComplete() ? 'text-theme-gold-ink font-semibold' : 'text-theme-muted' }}">{{ BanglaNumber::fraction($group->doneCount(), $group->total()) }}</text>
        </row>
    </accordion-header>
    <accordion-content>
        <column class="w-full">
            @foreach ($group->entries as $entry)
                @include('native.today.amal-row', ['entry' => $entry])
            @endforeach
        </column>
    </accordion-content>
</accordion>
