{{-- Loading skeleton for the week screen(s); pulses natively. --}}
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
    @include('native.skeletons.bone', ['class' => 'w-full h-[64] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[96] rounded-xl'])
    @include('native.skeletons.bone', ['class' => 'w-full h-[88] rounded-xl'])
    <row class="w-full items-center gap-1">
        @include('native.skeletons.bone', ['class' => 'w-[96] h-[14] rounded-md'])
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
    </row>
    <row class="w-full items-center gap-1">
        @include('native.skeletons.bone', ['class' => 'w-[96] h-[14] rounded-md'])
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
    </row>
    <row class="w-full items-center gap-1">
        @include('native.skeletons.bone', ['class' => 'w-[96] h-[14] rounded-md'])
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
    </row>
    <row class="w-full items-center gap-1">
        @include('native.skeletons.bone', ['class' => 'w-[96] h-[14] rounded-md'])
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
    </row>
    <row class="w-full items-center gap-1">
        @include('native.skeletons.bone', ['class' => 'w-[96] h-[14] rounded-md'])
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
    </row>
    <row class="w-full items-center gap-1">
        @include('native.skeletons.bone', ['class' => 'w-[96] h-[14] rounded-md'])
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
        <rect class="flex-1 h-[36] rounded-md bg-theme-line" />
    </row>
</column>
</scroll-view>
