{{-- Loading skeleton for the form screen(s); pulses natively. --}}
@use('App\Support\Skeleton')
<scroll-view class="w-full h-full bg-theme-background">
<column
    ref="skeleton"
    a11y-label="{{ __('app.loading') }}"
    class="w-full p-4 gap-3"
    :opacity="Skeleton::opacity()"
    :animate-duration="Skeleton::duration()"
    animate-easing="ease-in-out"
    :animate-loop="Skeleton::loops()"
>
    @include('native.skeletons.bone', ['class' => 'w-full h-[56] rounded-lg'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[56] rounded-lg'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[56] rounded-lg'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[56] rounded-lg'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[96] rounded-lg'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[96] rounded-lg'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[52] rounded-xl'])
</column>
</scroll-view>
