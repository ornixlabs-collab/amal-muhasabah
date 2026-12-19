@use('App\Icons\Android')
@use('App\Icons\Ios')
{{-- A row that opens another settings page. Params: ref, action, title, summary. --}}
<pressable ref="{{ $ref }}" @press="{{ $action }}" :press-scale="0.98" a11y-label="{{ $title }}, {{ $summary }}" class="w-full min-h-[56] flex-row items-center gap-3 py-2">
    <column class="flex-1 gap-[2]">
        <text class="text-base font-semibold text-theme-ink">{{ $title }}</text>
        <text class="text-sm text-theme-muted">{{ $summary }}</text>
    </column>
    <icon :ios="Ios::ChevronRight" :android="Android::ChevronRight" :size="22" class="text-theme-gold" />
</pressable>
