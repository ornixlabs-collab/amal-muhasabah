{{-- The amal of one category, from a tile of the star look. Params: sheetGroup, sheetOpen. --}}
@use('App\Support\BanglaNumber')
<bottom-sheet ref="category-sheet" :visible="$sheetOpen && $sheetGroup !== null" detents="fit" @dismiss="closeCategory">
    @if ($sheetGroup)
        <scroll-view class="w-full">
            <column class="w-full px-4 pb-6">
                <row class="w-full items-center gap-3 pb-2">
                    @include('native.today.icon-tile', ['icon' => \App\Support\AmalIcon::forCategory($sheetGroup->category), 'color' => $sheetGroup->category->color(), 'filled' => $sheetGroup->isComplete()])
                    <text class="flex-1 text-xl font-bold text-theme-primary">{{ $sheetGroup->category->label() }}</text>
                    <text class="text-base font-semibold text-theme-gold-ink">{{ BanglaNumber::fraction($sheetGroup->doneCount(), $sheetGroup->total()) }}</text>
                </row>
                @foreach ($sheetGroup->entries as $entry)
                    @include('native.today.amal-row', ['entry' => $entry])
                @endforeach
            </column>
        </scroll-view>
    @endif
</bottom-sheet>
