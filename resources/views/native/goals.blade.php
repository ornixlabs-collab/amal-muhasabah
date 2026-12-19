@use('App\Support\Entrance')
@use('App\Support\TourSpot')
@use('App\Icons\Android')
@use('App\Icons\Ios')
@use('App\Support\DateText')
<stack class="w-full h-full bg-theme-background">
<scroll-view ref="goals-screen" :auto-scroll-to="$tourScrollTo" auto-scroll-animated="true" class="w-full h-full bg-theme-background safe-area-top">
    @include('native.partials.screen-title', ['title' => $screenTitle])
    <column ref="enter-0" class="w-full px-4 pt-4" :opacity="TourSpot::opacity($tour, 'niyyah', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'niyyah')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @include('native.partials.entrance-poll')
        {{-- This month's niyyah --}}
        <column ref="niyyah-card" class="w-full rounded-xl bg-theme-surface border border-theme-gold-light p-4 gap-3">
            <column class="w-full gap-1">
                @include('native.partials.diamond-heading', ['title' => __('goals.niyyah_title')])
                <text class="text-xs text-theme-muted">{{ DateText::month($month) }}</text>
            </column>
            <outlined-text-input native:model="niyyah" label="{{ __('goals.niyyah_label') }}" multiline min-lines="2" max-length="2000" class="w-full" />
            @include('native.partials.save-button', ['ref' => 'niyyah-save', 'action' => 'saveNiyyah', 'feedback' => $feedback])
        </column>

    </column>
    <column ref="enter-1" class="w-full px-4 pt-4" :opacity="TourSpot::opacity($tour, 'review', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'review')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(1)" animate-easing="ease-out">
        {{-- Monthly review --}}
        <pressable
            ref="goals-review"
            @press="openReview"
            :press-scale="0.98"
            a11y-label="{{ __('goals.review_card') }}"
            a11y-hint="{{ __('goals.review_hint') }}"
            class="w-full min-h-[64] flex-row items-center gap-3 rounded-xl bg-theme-header px-4 py-3"
        >
            <icon :ios="Ios::ChartBarFill" :android="Android::BarChart" :size="24" class="text-theme-gold-light" />
            <column class="flex-1 gap-0">
                <text class="text-base font-semibold text-theme-on-header">{{ __('goals.review_card') }}</text>
                <text class="text-xs text-theme-gold-light">{{ __('goals.review_hint') }}</text>
            </column>
            <icon :ios="Ios::ChevronRight" :android="Android::ChevronRight" :size="20" class="text-theme-gold-light" />
        </pressable>

    </column>
    <column ref="enter-2" class="w-full p-4 gap-4" :opacity="TourSpot::opacity($tour, 'goals', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'goals')" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(2)" animate-easing="ease-out">
        {{-- Goals --}}
        <row class="w-full items-center">
            <column class="flex-1">
                @include('native.partials.diamond-heading', ['title' => __('goals.list_title')])
            </column>
            <pressable ref="goal-add" @press="newGoal" :press-scale="0.94" a11y-label="{{ __('goals.add') }}" class="min-h-[44] flex-row items-center gap-1 rounded-full border border-theme-gold px-3">
                <icon :ios="Ios::Plus" :android="Android::Add" :size="18" class="text-theme-gold-ink" />
                <text class="text-sm font-semibold text-theme-gold-ink">{{ __('goals.add') }}</text>
            </pressable>
        </row>

        @forelse ($goals as $goal)
            @include('native.partials.goal-card', ['goal' => $goal])
        @empty
            <column ref="goals-empty" class="w-full rounded-xl bg-theme-surface border border-theme-line p-4">
                <text class="text-sm text-theme-muted leading-relaxed">{{ __('goals.empty') }}</text>
            </column>
        @endforelse
    </column>
    @include('native.partials.tour-room')
</scroll-view>
@include('native.partials.save-ribbon', ['feedback' => $feedback, 'title' => __('goals.niyyah_saved')])
    @include('native.partials.tour-card')
</stack>
