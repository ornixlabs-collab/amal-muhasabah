<scroll-view ref="welcome" class="w-full h-full bg-theme-background safe-area-top safe-area-bottom">
    @if ($askedPermission)
        <column native:poll="1s" class="w-0 h-0" />
    @endif

    <column ref="welcome-step-{{ $stepKey }}" class="w-full p-5 gap-4" :opacity="1" animate-duration="250" animate-easing="ease-out">
        <text ref="welcome-step-line" class="text-sm text-theme-muted">{{ $stepLine }}</text>

        @if ($stepKey === 'niyyah')
            <column class="w-full rounded-2xl bg-theme-header border border-theme-gold p-6 gap-4 items-center">
                <image src="{{ public_path('images/mihrab.png') }}" alt="{{ __('app.a11y.mihrab') }}" fit="contain" class="w-[64] h-[80]" />
                <text class="text-2xl font-bold text-theme-gold-light text-center">{{ __('app.name') }}</text>
                <text class="text-lg text-theme-on-header text-center">{{ __('welcome.niyyah.heading') }}</text>
                <text font="Amiri-Regular" class="text-xl text-theme-gold-light text-center leading-relaxed">إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ</text>
                <text class="text-base text-theme-on-header text-center">{{ __('welcome.niyyah.hadith') }}</text>
                <text class="text-xs text-theme-gold-light text-center">{{ __('welcome.niyyah.source') }}</text>
            </column>
            <text class="text-base text-theme-ink leading-relaxed">{{ __('welcome.niyyah.body') }}</text>
        @elseif ($stepKey === 'name')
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
            @if ($stepKey !== 'niyyah')
                <button ref="welcome-back" label="{{ __('welcome.back') }}" variant="ghost" @press="previous" class="flex-1" />
            @endif
            @if ($isLast)
                <button ref="welcome-finish" label="{{ __('welcome.finish') }}" variant="primary" @press="finish" class="flex-1" />
            @else
                <button ref="welcome-next" label="{{ $stepKey === 'niyyah' ? __('welcome.niyyah.start') : __('welcome.next') }}" variant="primary" @press="next" class="flex-1" />
            @endif
        </row>
    </column>
</scroll-view>
