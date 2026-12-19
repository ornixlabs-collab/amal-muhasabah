@use('App\Icons\Ios')
@use('App\Icons\Android')
<column ref="mihrab-header" class="w-full items-center rounded-2xl bg-theme-header border border-theme-gold px-4 pt-6 pb-4 gap-1">
    <image
        ref="mihrab-art"
        src="{{ public_path('images/mihrab.png') }}"
        alt="{{ __('app.a11y.mihrab') }}"
        fit="contain"
        class="w-[64] h-[80]"
    />
    <text class="mt-2 text-sm text-theme-gold-light">{{ $greeting ?? __('app.greeting') }}</text>
    <text class="text-xl font-bold text-theme-on-header">{{ __('app.name') }}</text>

    <row class="w-full mt-2 items-center justify-between">
        <pressable
            ref="day-previous"
            @press="previousDay"
            :press-scale="0.88"
            a11y-label="{{ __('amal.today.previous_day') }}"
            class="w-[48] h-[48] items-center justify-center rounded-full"
        >
            <icon :ios="Ios::ChevronLeft" :android="Android::ChevronLeft" :size="22" class="text-theme-gold-light" />
        </pressable>

        <column class="flex-1 items-center gap-[2]">
            <text ref="today-date" class="text-center text-sm text-theme-on-header opacity-90">{{ $dateLine }}</text>
            <text ref="today-hijri" class="text-center text-xs text-theme-gold-light">{{ $hijriLine }}</text>
        </column>

        @if ($isToday)
            {{-- No future days: keep the date centred without a dead button. --}}
            <column class="w-[48] h-[48]" />
        @else
            <pressable
                ref="day-next"
                @press="nextDay"
                :press-scale="0.88"
                a11y-label="{{ __('amal.today.next_day') }}"
                class="w-[48] h-[48] items-center justify-center rounded-full"
            >
                <icon :ios="Ios::ChevronRight" :android="Android::ChevronRight" :size="22" class="text-theme-gold-light" />
            </pressable>
        @endif
    </row>

    @unless ($isToday)
        <pressable
            ref="day-today"
            @press="goToToday"
            :press-scale="0.94"
            a11y-label="{{ __('amal.today.back_to_today') }}"
            class="rounded-full border border-theme-gold px-4 py-[6]"
        >
            <text class="text-xs text-theme-gold-light">{{ __('amal.today.back_to_today') }}</text>
        </pressable>
    @endunless
</column>
