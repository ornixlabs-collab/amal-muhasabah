@use('App\Support\BanglaNumber')
@use('App\Support\Motion')
@php($beadMs = Motion::ms('progress'))
<row ref="progress-card" class="w-full items-center gap-4 rounded-xl bg-theme-surface border border-theme-line p-4">
    <column
        ref="progress-ring"
        a11y-label="{{ __('amal.today.progress_a11y', ['done' => BanglaNumber::digits($progress->done), 'total' => BanglaNumber::digits($progress->total)]) }}"
        class="relative w-[{{ $ring->diameter }}] h-[{{ $ring->diameter }}]"
    >
        @foreach ($ring->positions() as $index => $bead)
            <circle
                :width="$ring->beadSize"
                :height="$ring->beadSize"
                class="absolute top-[{{ $bead['top'] }}] left-[{{ $bead['left'] }}] bg-theme-line"
            />
        @endforeach
        @foreach ($ring->positions() as $index => $bead)
            <circle
                ref="bead-gold-{{ $index }}"
                :width="$ring->beadSize"
                :height="$ring->beadSize"
                :scale="$index < $filledBeads ? 1 : 0"
                :animate-duration="$beadMs + $index * 10"
                animate-easing="ease-out"
                class="absolute top-[{{ $bead['top'] }}] left-[{{ $bead['left'] }}] bg-theme-gold"
            />
        @endforeach
        <column class="absolute top-[0] left-[0] w-[{{ $ring->diameter }}] h-[{{ $ring->diameter }}] items-center justify-center">
            <text ref="progress-percent" class="text-2xl font-bold text-theme-primary">{{ BanglaNumber::percent($progress->ratio()) }}</text>
            <text class="text-xs text-theme-muted">{{ BanglaNumber::fraction($progress->done, $progress->total) }}</text>
        </column>
    </column>

    <column class="flex-1 gap-1">
        @include('native.partials.diamond-heading', ['title' => __('amal.today.progress_label')])
        @if ($progress->total === 0)
            <text class="text-sm text-theme-muted">{{ __('amal.today.nothing_due') }}</text>
        @else
            @foreach ($groups as $group)
                <row class="w-full justify-between">
                    <text class="text-xs text-theme-muted">{{ $group->category->label() }}</text>
                    <text class="text-xs {{ $group->isComplete() ? 'text-theme-gold-ink font-semibold' : 'text-theme-muted' }}">{{ BanglaNumber::fraction($group->doneCount(), $group->total()) }}</text>
                </row>
            @endforeach
        @endif
    </column>
</row>
