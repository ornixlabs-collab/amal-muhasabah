<scroll-view ref="welcome" class="w-full h-full bg-theme-background safe-area-top safe-area-bottom">
    @if ($askedPermission)
        <column native:poll="1s" class="w-0 h-0" />
    @endif

    @if ($stepKey === 'niyyah')
        @include('native.partials.welcome-hero')
    @else
    <column ref="welcome-step-{{ $stepKey }}" class="w-full p-5 gap-4" :opacity="1" animate-duration="250" animate-easing="ease-out">
        <text ref="welcome-step-line" class="text-sm text-theme-muted">{{ $stepLine }}</text>

        @if ($stepKey === 'name')
            @include('native.partials.diamond-heading', ['title' => __('welcome.name.heading')])
            <text class="text-sm text-theme-muted">{{ __('welcome.name.hint') }}</text>
            <outlined-text-input ref="welcome-name" native:model="name" label="{{ __('welcome.name.label') }}" max-length="40" class="w-full" />
        @elseif ($stepKey === 'location')
            @include('native.partials.diamond-heading', ['title' => __('welcome.location.heading')])
            <text class="text-sm text-theme-muted">{{ __('welcome.location.hint') }}</text>
            <column class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-3">
                @include('native.partials.location-picker')
            </column>
        @elseif ($stepKey === 'amal')
            @include('native.partials.diamond-heading', ['title' => __('welcome.amal.heading')])
            <text class="text-sm text-theme-muted">{{ __('welcome.amal.hint') }}</text>
            <text ref="welcome-tracked" class="text-sm font-semibold text-theme-primary">{{ $trackedLine }}</text>
            @foreach ($groups as $group)
                <column class="w-full rounded-xl bg-theme-surface border border-theme-line p-4 gap-1">
                    <text class="text-sm font-semibold text-theme-gold-ink">{{ $group['label'] }}</text>
                    @foreach ($group['items'] as $item)
                        <row ref="welcome-amal-{{ $item->id }}" class="w-full items-center min-h-[48] gap-3">
                            <text class="flex-1 text-base text-theme-ink">{{ $item->name }}</text>
                            <toggle ref="welcome-amal-toggle-{{ $item->id }}" :value="$item->is_active" @change="setTracked({{ $item->id }})" a11y-label="{{ $item->name }}" />
                        </row>
                    @endforeach
                </column>
            @endforeach
        @else
            @include('native.partials.diamond-heading', ['title' => __('welcome.notify.heading')])
            <text class="text-sm text-theme-muted">{{ __('welcome.notify.hint') }}</text>
            @if ($notificationsOn)
                <text ref="welcome-notify-on" class="text-base font-semibold text-theme-primary">{{ __('welcome.notify.allowed') }}</text>
            @else
                <button ref="welcome-allow" label="{{ __('welcome.notify.allow') }}" variant="secondary" @press="allowNotifications" class="w-full" />
            @endif
        @endif

        <row class="w-full gap-2 pt-2">
            <button ref="welcome-back" label="{{ __('welcome.back') }}" variant="ghost" @press="previous" class="flex-1" />
            @if ($isLast)
                <button ref="welcome-finish" label="{{ __('welcome.finish') }}" variant="primary" @press="finish" class="flex-1" />
            @else
                <button ref="welcome-next" label="{{ __('welcome.next') }}" variant="primary" @press="next" class="flex-1" />
            @endif
        </row>
    </column>
    @endif
</scroll-view>
