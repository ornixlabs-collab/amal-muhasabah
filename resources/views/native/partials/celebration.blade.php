@use('App\Support\Motion')
{{-- A real modal: screen readers announce it and stay inside it until it closes. --}}
<modal :visible="$celebrating" dismissible @dismiss="closeCelebration">
    <column ref="celebration" class="w-full items-center gap-3 rounded-2xl bg-theme-header border-2 border-theme-gold p-6">
        @if (config('amal.celebration.lottie'))
            <lottie-view src="{{ config('amal.celebration.animation') }}" :loop="false" :size="0.7" a11y-label="{{ __('amal.celebration.title') }}" />
        @else
            <row class="items-center justify-center gap-4 py-4">
                @foreach ([16, 26, 16] as $size)
                    <rect
                        :width="$size"
                        :height="$size"
                        rotate="45"
                        :scale="1.15"
                        :animate-duration="Motion::reduced() ? 0 : 900"
                        animate-loop
                        animate-easing="ease-in-out"
                        class="bg-theme-gold"
                    />
                @endforeach
            </row>
        @endif
        <text class="text-3xl font-bold text-theme-gold-light">{{ __('amal.celebration.title') }}</text>
        <text class="text-center text-sm text-theme-on-header">{{ __('amal.celebration.body') }}</text>
        <button ref="celebration-close" label="{{ __('amal.celebration.close') }}" variant="secondary" @press="closeCelebration" class="mt-2" />
    </column>
</modal>
