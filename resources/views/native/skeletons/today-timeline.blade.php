@use('App\Support\Skeleton')
<column class="w-full h-[306] bg-theme-header rounded-b-[28]" />
<column
    ref="skeleton"
    a11y-label="{{ __('app.loading') }}"
    class="w-full px-4 pt-5 gap-5"
    :opacity="Skeleton::opacity()"
    :animate-duration="Skeleton::duration()"
    animate-easing="ease-in-out"
    :animate-loop="Skeleton::loops()"
>
    @foreach (range(1, 4) as $block)
        <row class="w-full items-start gap-3">
            <circle :size="44" class="bg-theme-line" />
            <column class="flex-1 gap-3 pt-3">
                @include('native.skeletons.bone', ['class' => 'w-[40%] h-[16] rounded-md'])
                @include('native.skeletons.bone', ['class' => 'w-full h-[66] rounded-2xl'])
            </column>
        </row>
    @endforeach
</column>
