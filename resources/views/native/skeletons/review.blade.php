{{-- Loading skeleton for the review screen(s); pulses natively. --}}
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
    @include('native.skeletons.bone', ['class' => 'w-full h-[64] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[96] rounded-xl'])
    <row class="w-full h-[150] items-end gap-3 px-4">
        <rect class="flex-1 h-[70] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[110] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[90] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[40] rounded-md bg-theme-line" />
    </row>
    @include('native.skeletons.bone', ['class' => 'w-full h-[72] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[160] rounded-xl'])
</column>
</scroll-view>
