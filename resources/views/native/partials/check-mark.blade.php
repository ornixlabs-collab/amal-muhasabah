@use('App\Icons\Ios')
@use('App\Icons\Android')
@use('App\Support\Motion')
@php($popMs = Motion::ms('check_pop'))
<column class="relative w-[28] h-[28]">
    <circle :width="28" :height="28" class="absolute top-[0] left-[0] border-2 border-theme-gold" />
    <circle
        :width="28"
        :height="28"
        :scale="$done ? 1 : 0"
        :animate-duration="$popMs"
        animate-easing="ease-out"
        class="absolute top-[0] left-[0] bg-theme-primary"
    />
    <column
        :scale="$done ? 1 : 0.4"
        :animate-duration="$popMs"
        animate-easing="ease-out"
        class="absolute top-[0] left-[0] w-[28] h-[28] items-center justify-center {{ $done ? 'opacity-100' : 'opacity-0' }}"
    >
        <icon :ios="Ios::Checkmark" :android="Android::Check" :size="16" class="text-theme-on-primary" />
    </column>
</column>
