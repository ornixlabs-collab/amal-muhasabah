@use('App\Support\Palette')
@use('App\Support\Skeleton')
<amal-sky nodes="0.06,0.28,0.5,0.72,0.94" ground="{{ Palette::pair('background') }}" :moving="false" class="w-full h-[310]" />
<column
    ref="skeleton"
    a11y-label="{{ __('app.loading') }}"
    class="w-full px-4 pt-2 gap-3"
    :opacity="Skeleton::opacity()"
    :animate-duration="Skeleton::duration()"
    animate-easing="ease-in-out"
    :animate-loop="Skeleton::loops()"
>
    <row class="w-full h-[206] items-start rounded-2xl bg-theme-surface border border-theme-line px-2 pt-12">
        @foreach (range(1, 5) as $disc)
            <column class="flex-1 items-center gap-2">
                <circle :size="50" class="bg-theme-line" />
                @include('native.skeletons.bone', ['class' => 'w-[36] h-[10] rounded-md'])
                @include('native.skeletons.bone', ['class' => 'w-[30] h-[8] rounded-md'])
            </column>
        @endforeach
    </row>
    <column class="w-full h-[112] rounded-2xl bg-theme-surface border border-theme-line p-4 gap-4">
        @include('native.skeletons.bone', ['class' => 'w-[45%] h-[16] rounded-md'])
        @include('native.skeletons.bone', ['class' => 'w-full h-[10] rounded-full'])
    </column>
    <column class="w-full h-[162] rounded-2xl bg-theme-surface border border-theme-line p-4 gap-4">
        @include('native.skeletons.bone', ['class' => 'w-[40%] h-[16] rounded-md'])
        @include('native.skeletons.bone', ['class' => 'w-[110] h-[40] rounded-full'])
    </column>
</column>
