{{-- The day's arc: sky with sun or moon, fard row, progress, tasbih, categories. --}}
@use('App\Support\Entrance')
@use('App\Support\TourSpot')
@use('App\Support\Motion')
<column ref="today-header" :opacity="TourSpot::opacity($tour, 'header')" :blur="TourSpot::blur($tour, 'header')" :animate-duration="Motion::ms('tour_focus')" class="w-full">
    @include('native.partials.entrance-poll')
    @include('native.today.sky')
</column>
<column ref="enter-prayer" class="w-full px-4 pt-2" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
    @include('native.today.salah-card', ['titled' => true])
</column>
@if ($progress->total > 0)
<column ref="enter-1" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(1)" animate-easing="ease-out">
    @include('native.today.progress-card')
</column>
@endif
@if ($tasbih)
<column ref="enter-2" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(2)" animate-easing="ease-out">
    @include('native.today.tasbih-card')
</column>
@endif
@foreach ($otherGroups as $group)
<column ref="enter-group-{{ $loop->index }}" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms($loop->index + 3)" animate-easing="ease-out">
    @include('native.today.amal-group', ['group' => $group, 'expanded' => $loop->index < 3])
</column>
@endforeach
@if ($progress->total === 0)
<column ref="enter-empty" class="w-full px-4 pt-3" :opacity="TourSpot::opacity($tour, 'amal', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'amal')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(3)" animate-easing="ease-out">
    <column ref="today-empty" class="w-full rounded-2xl bg-theme-surface border border-theme-line p-4">
        <text class="text-sm text-theme-muted">{{ __('amal.today.nothing_due') }}</text>
    </column>
</column>
@endif
<column ref="enter-edit" class="w-full px-4 pt-3 pb-4" :opacity="TourSpot::opacity($tour, 'copy', Entrance::opacity($entering))" :blur="TourSpot::blur($tour, 'copy')" :translate-y="Entrance::shift($entering, $slideFrom)" :translate-x="Entrance::slide($entering, $slideFrom)" :animate-duration="Entrance::ms(count($otherGroups) + 3)" animate-easing="ease-out">
    @include('native.today.edit-button')
</column>
