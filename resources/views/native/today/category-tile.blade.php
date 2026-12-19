{{-- A category as a tile that opens its sheet. Params: group. --}}
@use('App\Support\AmalIcon')
@use('App\Support\BanglaNumber')
@use('App\Support\Motion')
@use('App\Support\Palette')
@php($color = $group->category->color())
<pressable
    ref="tile-{{ $group->category->value }}"
    @press="openCategory({{ $group->category->position() }})"
    :press-scale="0.96"
    a11y-label="{{ $group->category->label() }}, {{ BanglaNumber::fraction($group->doneCount(), $group->total()) }}"
    class="flex-1 h-[84] flex-row items-center gap-3 rounded-2xl bg-theme-surface border border-theme-line px-3"
>
    <column class="relative w-[50] h-[50]">
        <amal-ring
            :value="$group->doneCount() / max(1, $group->total())"
            :stroke="4"
            color="{{ Palette::pair($color) }}"
            track="{{ Palette::pair($color.'-tint') }}"
            fill="{{ Palette::pair($color.'-tint') }}"
            :moving="! Motion::reduced()"
            class="absolute top-[0] left-[0] w-[50] h-[50]"
        />
        <column class="absolute top-[0] left-[0] w-[50] h-[50] items-center justify-center">
            <icon name="{{ AmalIcon::forCategory($group->category) }}" :size="22" class="text-theme-{{ $color }}" />
        </column>
    </column>
    <column class="flex-1">
        <text class="text-sm font-semibold text-theme-ink">{{ $group->category->label() }}</text>
        <text class="text-xs text-theme-muted">{{ BanglaNumber::fraction($group->doneCount(), $group->total()) }}</text>
    </column>
</pressable>
