@use('App\Support\BanglaNumber')
<accordion
    ref="group-{{ $group->category->value }}"
    native:key="group-{{ $group->category->value }}"
    expanded="true"
    a11y-label="{{ $group->category->label() }}"
    class="w-full rounded-xl bg-theme-surface border border-theme-line px-3 py-3"
>
    <accordion-header>
        <row class="items-center gap-2 py-1">
            <rect :width="8" :height="8" rotate="45" class="bg-theme-gold" />
            <text class="text-base font-semibold text-theme-primary">{{ $group->category->label() }}</text>
            <text class="text-xs {{ $group->isComplete() ? 'text-theme-gold-ink font-semibold' : 'text-theme-muted' }}">{{ BanglaNumber::fraction($group->doneCount(), $group->total()) }}</text>
        </row>
    </accordion-header>
    <accordion-content>
        <column class="w-full gap-1 pt-2">
            @foreach ($group->entries as $entry)
                @include('native.partials.amal-row', ['entry' => $entry])
            @endforeach
        </column>
    </accordion-content>
</accordion>
