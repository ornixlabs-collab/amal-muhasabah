<column ref="{{ $ref }}" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-2">
    @include('native.partials.diamond-heading', ['title' => __('app.coming_soon')])
    <text class="text-sm text-theme-muted leading-relaxed">{{ $body }}</text>
</column>
