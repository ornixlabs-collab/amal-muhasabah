@use('App\Support\Entrance')
{{-- One settings choice with previews (SettingsChoice). Params: choice, lead, options. --}}
<scroll-view ref="settings-choice" class="w-full h-full bg-theme-background">
    <column ref="enter-0" class="w-full px-4 pt-2 pb-6 gap-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @include('native.partials.entrance-poll')
        <text class="w-full text-sm text-theme-muted px-1 pb-1">{{ $lead }}</text>
        @foreach ($options as $index => $option)
            <pressable
                ref="{{ $choice }}-style-{{ $option['name'] }}"
                @press="choose({{ $index }})"
                :press-scale="0.98"
                a11y-label="{{ $option['label'] }}, {{ $option['hint'] }}{{ $option['selected'] ? ', '.__('amal.today.selected') : '' }}"
                class="w-full rounded-[18] bg-theme-surface overflow-hidden {{ $option['selected'] ? 'border-2 border-theme-gold' : 'border border-theme-line/60' }}"
            >
                <column class="w-full h-[88] items-center justify-center bg-theme-surface-variant">
                    @if ($choice === 'tab')
                        @include('native.partials.tab-style-preview', ['style' => $option['name']])
                    @else
                        <icon name="custom:{{ $option['icon'] }}" :size="40" class="text-theme-gold-ink" />
                    @endif
                </column>
                <row class="w-full items-center gap-3 px-4 py-3">
                    <column class="flex-1 gap-[2]">
                        <text class="text-base font-medium text-theme-ink">{{ $option['label'] }}</text>
                        <text class="text-sm text-theme-muted">{{ $option['hint'] }}</text>
                    </column>
                    @if ($option['selected'])
                        <column class="w-[24] h-[24] rounded-full items-center justify-center bg-theme-primary">
                            <icon name="custom:check" :size="15" class="text-theme-on-primary" />
                        </column>
                    @else
                        <column class="w-[24] h-[24] rounded-full border-2 border-theme-muted" />
                    @endif
                </row>
            </pressable>
        @endforeach
        @if ($choice === 'alarm')
            @include('native.partials.outline-button', ['ref' => 'alarm-preview', 'action' => 'previewAlarm', 'label' => __('alarm.preview'), 'icon' => 'alarm-clock'])
        @endif
    </column>
</scroll-view>
