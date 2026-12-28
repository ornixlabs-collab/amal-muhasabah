{{--
    A labelled on/off preference. Params: ref, action, title, hint, value, first,
    icon (optional: with it the row gets an icon tile and its own side padding,
    as in the Settings list; without it, it sits inside a padded card).
--}}
@php($inList = isset($icon))
<row ref="{{ $ref }}" class="w-full items-center min-h-[56] gap-3 {{ $inList ? 'px-4 py-2' : '' }} {{ $first ? '' : ($inList ? 'border-t border-theme-line/60' : 'border-t border-theme-line/50 pt-2') }}">
    @if ($inList)
        @include('native.partials.settings-tile', ['icon' => $icon])
    @endif
    <column class="flex-1 gap-[2]">
        <text class="text-base {{ $inList ? 'font-medium' : '' }} text-theme-ink">{{ $title }}</text>
        <text class="{{ $inList ? 'text-sm' : 'text-xs' }} text-theme-muted">{{ $hint }}</text>
    </column>
    <toggle ref="{{ $ref }}-toggle" :value="$value" @change="{{ $action }}" a11y-label="{{ $title }}" />
</row>
