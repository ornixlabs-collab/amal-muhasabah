{{-- A labelled on/off preference. Params: ref, action, title, hint, value, first. --}}
<row ref="{{ $ref }}" class="w-full items-center min-h-[56] gap-3 {{ $first ? '' : 'border-t border-theme-line/50 pt-2' }}">
    <column class="flex-1 gap-[2]">
        <text class="text-base text-theme-ink">{{ $title }}</text>
        <text class="text-xs text-theme-muted">{{ $hint }}</text>
    </column>
    <toggle ref="{{ $ref }}-toggle" :value="$value" @change="{{ $action }}" a11y-label="{{ $title }}" />
</row>
