@use('App\Support\BanglaNumber')
{{-- One amal's month score. Params: ref, title, score (?ItemScore), highlight. --}}
<column ref="{{ $ref }}" class="flex-1 rounded-xl bg-theme-surface border {{ $highlight ? 'border-theme-gold' : 'border-theme-line' }} p-3 gap-1">
    <text class="text-xs text-theme-muted">{{ $title }}</text>
    @if ($score)
        <text class="text-sm font-semibold text-theme-ink">{{ $score->item->name }}</text>
        <text class="text-xs {{ $highlight ? 'text-theme-gold-ink' : 'text-theme-muted' }}">{{ BanglaNumber::percent($score->ratio()) }} · {{ __('review.item_score', ['done' => BanglaNumber::digits($score->done), 'due' => BanglaNumber::digits($score->due)]) }}</text>
    @else
        <text class="text-xs text-theme-muted">{{ __('review.not_enough') }}</text>
    @endif
</column>
