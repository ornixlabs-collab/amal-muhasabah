@use('App\Support\Entrance')
@use('App\Support\TourSpot')
@use('App\Icons\Android')
@use('App\Icons\Ios')
@use('App\Support\DateText')
<column class="relative w-full h-full">
    <scroll-view ref="achievements-screen" :auto-scroll-to="$tourScrollTo" auto-scroll-animated="true" class="w-full h-full bg-theme-background safe-area-top">
        @include('native.partials.screen-title', ['title' => $screenTitle])
        <column ref="enter-0" class="w-full px-4 pt-4 gap-4" :opacity="TourSpot::opacity($tour, 'badges', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'badges')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.entrance-poll')
            @if ($animating)
                <column native:poll="150ms" class="w-[0] h-[0]" />
            @endif

            @include('native.partials.diamond-heading', ['title' => __('achievements.badges_title')])
            <column class="w-full gap-3">
                @foreach (array_chunk($statuses, 2) as $pair)
                    <row class="w-full gap-3">
                        @foreach ($pair as $status)
                            @include('native.partials.badge-card', [
                                'status' => $status,
                                'isCelebrating' => in_array($status->badge->value, $celebrating, true),
                                'revealed' => $revealed,
                                'glowing' => $glowing,
                            ])
                        @endforeach
                    </row>
                @endforeach
            </column>

        </column>
        <column ref="enter-1" class="w-full p-4 gap-4" :opacity="TourSpot::opacity($tour, 'log', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'log')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(1)" animate-easing="ease-out">
            <row class="w-full items-center">
                <column class="flex-1">
                    @include('native.partials.diamond-heading', ['title' => __('achievements.log_title')])
                </column>
                <pressable ref="achievement-add" @press="newAchievement" :press-scale="0.94" a11y-label="{{ __('achievements.add') }}" class="min-h-[44] flex-row items-center gap-1 rounded-full border border-theme-gold px-3">
                    <icon :ios="Ios::Plus" :android="Android::Add" :size="18" class="text-theme-gold-ink" />
                    <text class="text-sm font-semibold text-theme-gold-ink">{{ __('achievements.add') }}</text>
                </pressable>
            </row>

            @forelse ($entries as $entry)
                <pressable
                    ref="achievement-{{ $entry->id }}"
                    @press="openAchievement({{ $entry->id }})"
                    :press-scale="0.98"
                    a11y-label="{{ DateText::day($entry->date) }}, {{ $entry->title }}"
                    class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-1"
                >
                    <row class="w-full items-center gap-2">
                        <rect :width="8" :height="8" rotate="45" class="bg-theme-gold" />
                        <text class="flex-1 text-base font-semibold text-theme-ink">{{ $entry->title }}</text>
                    </row>
                    <text class="text-xs text-theme-muted">{{ implode(' · ', array_filter([DateText::day($entry->date), $entry->category?->label()])) }}</text>
                    @if ($entry->lesson)
                        <text class="text-sm text-theme-ink leading-relaxed">{{ $entry->lesson }}</text>
                    @endif
                </pressable>
            @empty
                <column ref="achievements-empty" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4">
                    <text class="text-sm text-theme-muted leading-relaxed">{{ __('achievements.empty') }}</text>
                </column>
            @endforelse
        </column>
        @include('native.partials.tour-room')
    </scroll-view>
    @include('native.partials.tour-card')
</column>
