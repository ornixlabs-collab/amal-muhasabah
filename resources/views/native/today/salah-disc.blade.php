{{-- One prayer of the salah card. Params: prayerOfDay, done, isNext, time, disc, ink, popMs. --}}
@use('App\Support\AmalIcon')
<column class="relative w-[52] h-[52]">
    <column class="absolute top-[0] left-[0] w-[50] h-[50] items-center justify-center rounded-full border-2 {{ $disc }}">
        <icon name="{{ AmalIcon::forPrayer($prayerOfDay['icon'] ?? $prayerOfDay['name']) }}" :size="24" class="{{ $ink }}" />
    </column>
    <column
        :scale="$done ? 1 : 0"
        :animate-duration="$popMs"
        animate-easing="ease-out"
        class="absolute top-[32] left-[32] w-[20] h-[20] items-center justify-center rounded-full bg-theme-gold-light border-2 border-theme-surface"
    >
        <icon name="custom:check" :size="12" class="text-[#0D4A3A]" />
    </column>
</column>
<text class="text-center text-sm {{ $isNext ? 'font-bold text-theme-gold-ink' : 'text-theme-ink' }}">{{ $prayerOfDay['label'] }}</text>
<text ref="prayer-time-{{ $prayerOfDay['name'] }}" class="text-center text-xs text-theme-muted">{{ $time }}</text>
