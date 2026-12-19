@use('App\Icons\Ios')
@use('App\Icons\Android')
@use('App\Support\Entrance')
<column ref="today-root" class="relative w-full h-full bg-theme-background">
    <gesture-area
        @swipe="onSwipe"
        a11y-label="{{ __('amal.today.swipe_area') }}"
        a11y-hint="{{ __('amal.today.swipe_hint') }}"
        class="w-full h-full"
    >
        {{--
            Each card and amal group is a direct child of the scroll view: on
            Android that is a LazyColumn with one item per child, so only what
            is on screen gets built when switching to this tab. Each item rises
            and brightens into place after the skeleton (App\Support\Entrance);
            the poll that settles them sits in the first, always-visible item.
        --}}
        <scroll-view ref="today-screen" class="w-full h-full bg-theme-background safe-area-top">
            <column ref="enter-0" class="w-full px-4 pt-4" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
                @include('native.partials.entrance-poll')
                @include('native.partials.mihrab-header', ['dateLine' => $dateLine, 'hijriLine' => $hijriLine, 'isToday' => $isToday, 'greeting' => $greeting])
            </column>
            @if ($prayer)
                <column ref="enter-prayer" class="w-full px-4 pt-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(1)" animate-easing="ease-out">
                    @include('native.partials.prayer-card')
                </column>
            @endif
            <column ref="enter-1" class="w-full px-4 pt-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(1)" animate-easing="ease-out">
                @include('native.partials.progress-ring')
            </column>

            @if ($tasbih)
                <column ref="enter-2" class="w-full px-4 pt-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(2)" animate-easing="ease-out">
                    @include('native.partials.tasbih-card')
                </column>
            @endif

            @forelse ($groups as $group)
                <column ref="enter-group-{{ $loop->index }}" class="w-full px-4 pt-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms($loop->index + 3)" animate-easing="ease-out">
                    @include('native.partials.amal-group', ['group' => $group])
                </column>
            @empty
                <column ref="enter-empty" class="w-full px-4 pt-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(3)" animate-easing="ease-out">
                    <column ref="today-empty" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4">
                        <text class="text-sm text-theme-muted">{{ __('amal.today.nothing_due') }}</text>
                    </column>
                </column>
            @endforelse

            <column ref="enter-edit" class="w-full px-4 pt-3 pb-4" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(count($groups) + 3)" animate-easing="ease-out">
                <pressable
                    ref="edit-amal-list"
                    @press="openEditor"
                    :press-scale="0.96"
                    a11y-label="{{ __('amal.today.edit_list') }}"
                    class="w-full min-h-[48] flex-row items-center justify-center gap-2 rounded-xl border border-theme-gold py-3"
                >
                    <icon :ios="Ios::SquareAndPencil" :android="Android::Edit" :size="18" class="text-theme-gold-ink" />
                    <text class="text-sm font-semibold text-theme-gold-ink">{{ __('amal.today.edit_list') }}</text>
                </pressable>
            </column>
        </scroll-view>
    </gesture-area>

    @include('native.partials.celebration')
</column>
