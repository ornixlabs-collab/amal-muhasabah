@use('App\Support\Skeleton')
<column
    ref="skeleton"
    a11y-label="{{ __('app.loading') }}"
    class="w-full px-4 pt-[132] gap-3"
    :opacity="Skeleton::opacity()"
    :animate-duration="Skeleton::duration()"
    animate-easing="ease-in-out"
    :animate-loop="Skeleton::loops()"
>
    <row class="w-full items-center gap-4">
        <amal-star :value="0" :moving="false" class="w-[168] h-[168]" />
        <column class="flex-1 gap-3">
            @include('native.skeletons.bone', ['class' => 'w-[50%] h-[12] rounded-md'])
            @include('native.skeletons.bone', ['class' => 'w-[90%] h-[24] rounded-md'])
            @include('native.skeletons.bone', ['class' => 'w-[70%] h-[12] rounded-md'])
        </column>
    </row>
    <row class="w-full h-[162] items-start rounded-2xl bg-theme-surface border border-theme-line px-2 pt-4">
        @foreach (range(1, 5) as $disc)
            <column class="flex-1 items-center gap-2">
                <circle :size="50" class="bg-theme-line" />
                @include('native.skeletons.bone', ['class' => 'w-[36] h-[10] rounded-md'])
                @include('native.skeletons.bone', ['class' => 'w-[30] h-[8] rounded-md'])
            </column>
        @endforeach
    </row>
    @foreach (range(1, 3) as $pair)
        <row class="w-full gap-3">
            <column class="flex-1 h-[84] rounded-2xl bg-theme-surface border border-theme-line" />
            <column class="flex-1 h-[84] rounded-2xl bg-theme-surface border border-theme-line" />
        </row>
    @endforeach
</column>
