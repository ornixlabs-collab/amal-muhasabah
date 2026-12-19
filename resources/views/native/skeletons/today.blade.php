{{--
    Loading skeleton for the today screen; pulses natively. It draws the
    real cards' shells at their real sizes (mihrab header, progress card,
    tasbih card, first amal group) so the content fills in without moving.
    Keep the heights in step with those partials.
--}}
@use('App\Support\Skeleton')
<scroll-view class="w-full h-full bg-theme-background safe-area-top">
<column
    ref="skeleton"
    a11y-label="{{ __('app.loading') }}"
    class="w-full px-4 pt-4 gap-3"
    :opacity="Skeleton::opacity()"
    :animate-duration="Skeleton::duration()"
    animate-easing="ease-in-out"
    :animate-loop="Skeleton::loops()"
>
    {{-- Mihrab header --}}
    <column class="w-full h-[251] items-center rounded-2xl bg-theme-header border border-theme-gold pt-6 gap-3">
        @include('native.skeletons.bone', ['class' => 'w-[64] h-[84] rounded-t-full'])
        @include('native.skeletons.bone', ['class' => 'w-[45%] h-[14] rounded-md'])
        @include('native.skeletons.bone', ['class' => 'w-[55%] h-[24] rounded-md'])
        @include('native.skeletons.bone', ['class' => 'w-[60%] h-[14] rounded-md mt-2'])
    </column>

    {{-- Progress card --}}
    <row class="w-full h-[200] items-center gap-4 rounded-xl bg-theme-surface border border-theme-line p-4">
        <circle :size="136" class="bg-theme-line" />
        <column class="flex-1 gap-3">
            @include('native.skeletons.bone', ['class' => 'w-[70%] h-[16] rounded-md'])
            @include('native.skeletons.bone', ['class' => 'w-full h-[10] rounded-md'])
            @include('native.skeletons.bone', ['class' => 'w-full h-[10] rounded-md'])
            @include('native.skeletons.bone', ['class' => 'w-full h-[10] rounded-md'])
            @include('native.skeletons.bone', ['class' => 'w-[80%] h-[10] rounded-md'])
        </column>
    </row>

    {{-- Tasbih card --}}
    <column class="w-full h-[282] items-center gap-4 rounded-xl bg-theme-surface border border-theme-line p-4">
        @include('native.skeletons.bone', ['class' => 'w-[40%] h-[16] rounded-md self-start'])
        <row class="gap-2">
            @include('native.skeletons.bone', ['class' => 'w-[96] h-[34] rounded-full'])
            @include('native.skeletons.bone', ['class' => 'w-[72] h-[34] rounded-full'])
            @include('native.skeletons.bone', ['class' => 'w-[72] h-[34] rounded-full'])
        </row>
        <circle :size="132" class="bg-theme-line" />
    </column>

    {{-- First amal group --}}
    <column class="w-full h-[240] rounded-xl bg-theme-surface border border-theme-line p-4 gap-4">
        @include('native.skeletons.bone', ['class' => 'w-[45%] h-[16] rounded-md'])
        @include('native.skeletons.bone', ['class' => 'w-full h-[28] rounded-md'])
        @include('native.skeletons.bone', ['class' => 'w-full h-[28] rounded-md'])
        @include('native.skeletons.bone', ['class' => 'w-full h-[28] rounded-md'])
    </column>
</column>
</scroll-view>
