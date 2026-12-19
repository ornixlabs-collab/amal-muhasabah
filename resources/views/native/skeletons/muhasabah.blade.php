{{-- Loading skeleton for the muhasabah screen(s); pulses natively. --}}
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
    @include('native.skeletons.bone', ['class' => 'w-full h-[96] rounded-xl'])
    <row class="w-full gap-3">
        <circle :size="30" class="bg-theme-line" />
        <circle :size="30" class="bg-theme-line" />
        <circle :size="30" class="bg-theme-line" />
        <circle :size="30" class="bg-theme-line" />
        <circle :size="30" class="bg-theme-line" />
    </row>
    @include('native.skeletons.bone', ['class' => 'w-full h-[88] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[88] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[88] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[88] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[52] rounded-xl'])
</column>
</scroll-view>
