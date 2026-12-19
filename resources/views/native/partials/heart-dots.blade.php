{{-- Read-only heart state: :rating of :max filled gold dots. --}}
<row class="items-center gap-1" a11y-label="{{ __('week.muhasabah.heart') }}: {{ $rating ? __('week.muhasabah.heart_a11y', ['n' => \App\Support\BanglaNumber::digits($rating), 'max' => \App\Support\BanglaNumber::digits($max)]) : __('week.muhasabah.heart_none') }}">
    @for ($n = 1; $n <= $max; $n++)
        <circle :size="$size ?? 10" class="{{ $rating !== null && $n <= $rating ? 'bg-theme-gold' : 'bg-theme-line' }}" />
    @endfor
</row>
