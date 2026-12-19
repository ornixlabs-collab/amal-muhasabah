{{-- Loading skeleton for the list screen(s); pulses natively. --}}
@use('App\Support\Skeleton')
<scroll-view class="w-full h-full bg-theme-background {{ ($pageTitle ?? null) ? 'safe-area-top' : '' }}">
@if ($pageTitle ?? null)
    @include('native.partials.screen-title', ['title' => $pageTitle])
@endif
<column
    ref="skeleton"
    a11y-label="{{ __('app.loading') }}"
    class="w-full p-4 gap-3"
    :opacity="Skeleton::opacity()"
    :animate-duration="Skeleton::duration()"
    animate-easing="ease-in-out"
    :animate-loop="Skeleton::loops()"
>
    @include('native.skeletons.bone', ['class' => 'w-full h-[60] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[60] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[60] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[60] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[60] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[60] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[60] rounded-xl'])
</column>
</scroll-view>
