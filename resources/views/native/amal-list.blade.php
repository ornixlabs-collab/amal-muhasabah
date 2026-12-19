@use('App\Support\Entrance')
@use('App\Icons\Ios')
@use('App\Icons\Android')
@use('App\Enums\AmalKind')
@use('App\Enums\AmalSchedule')
@use('App\Support\BanglaNumber')
<column class="w-full h-full bg-theme-background">
    <scroll-view class="w-full h-full">
        <column ref="enter-0" class="w-full p-4 gap-3" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
            @include('native.partials.entrance-poll')
            @foreach ($sections as $section)
                <column ref="section-{{ $section['category']->value }}" class="w-full rounded-xl bg-theme-surface border border-theme-line p-3 gap-1">
                    @include('native.partials.diamond-heading', ['title' => $section['category']->label()])

                    @foreach ($section['items'] as $item)
                        <row class="w-full items-center gap-1">
                            <pressable
                                ref="amal-edit-{{ $item->id }}"
                                @press="edit({{ $item->id }})"
                                :press-scale="0.98"
                                a11y-label="{{ $item->name }}"
                                a11y-hint="{{ __('amal.editor.edit') }}"
                                class="flex-1 min-h-[48] justify-center py-2"
                            >
                                <text class="text-base {{ $item->is_active ? 'text-theme-ink' : 'text-theme-muted' }}">{{ $item->name }}</text>
                                <text class="text-xs text-theme-muted">
                                    {{ $item->schedule === AmalSchedule::Days
                                        ? collect($item->schedule_days ?? [])->map(fn ($day) => $weekdays[$day])->join(', ')
                                        : $item->schedule->label() }}
                                    @if ($item->kind === AmalKind::Counter) · {{ BanglaNumber::digits($item->target_count) }} {{ $item->unit }} @endif
                                    @unless ($item->is_active) · {{ __('amal.editor.paused') }} @endunless
                                </text>
                            </pressable>
                            <pressable
                                ref="amal-up-{{ $item->id }}"
                                @press="moveUp({{ $item->id }})"
                                :press-scale="0.85"
                                a11y-label="{{ $item->name }}: {{ __('amal.editor.move_up') }}"
                                class="w-[44] h-[44] items-center justify-center rounded-full"
                            >
                                <icon :ios="Ios::ArrowUp" :android="Android::ArrowUpward" :size="18" class="text-theme-muted" />
                            </pressable>
                            <pressable
                                ref="amal-down-{{ $item->id }}"
                                @press="moveDown({{ $item->id }})"
                                :press-scale="0.85"
                                a11y-label="{{ $item->name }}: {{ __('amal.editor.move_down') }}"
                                class="w-[44] h-[44] items-center justify-center rounded-full"
                            >
                                <icon :ios="Ios::ArrowDown" :android="Android::ArrowDownward" :size="18" class="text-theme-muted" />
                            </pressable>
                        </row>
                    @endforeach
                </column>
            @endforeach

            <button ref="amal-add" label="{{ __('amal.editor.add') }}" variant="primary" icon="plus" @press="create" class="w-full" />
        </column>
    </scroll-view>

    <bottom-sheet
        :visible="$sheetOpen"
        title="{{ $editingId ? __('amal.editor.edit') : __('amal.editor.add') }}"
        detents="large"
        @dismiss="closeSheet"
    >
        <scroll-view class="w-full">
            <column class="w-full p-4 gap-3">
                <outlined-text-input native:model="name" label="{{ __('amal.editor.name') }}" max-length="80" />
                <outlined-text-input native:model="note" label="{{ __('amal.editor.note') }}" max-length="80" />
                <select :options="$categoryOptions" value="{{ $categoryLabel }}" label="{{ __('amal.editor.category') }}" @change="setCategory" />
                <select :options="$kindOptions" value="{{ $kindLabel }}" label="{{ __('amal.editor.kind') }}" @change="setKind" />

                @if ($kind === AmalKind::Counter->value)
                    <row class="w-full gap-2">
                        <outlined-text-input native:model="targetCount" label="{{ __('amal.editor.target') }}" keyboard="number" class="flex-1" />
                        <outlined-text-input native:model="unit" label="{{ __('amal.editor.unit') }}" max-length="20" class="flex-1" />
                    </row>
                @endif

                <select :options="$scheduleOptions" value="{{ $scheduleLabel }}" label="{{ __('amal.editor.schedule') }}" @change="setSchedule" />

                @if ($schedule === AmalSchedule::Days->value)
                    <text class="text-sm text-theme-muted">{{ __('amal.editor.days') }}</text>
                    <row class="w-full gap-1 justify-between">
                        @foreach ($weekdays as $day => $dayName)
                            @php($picked = in_array($day, $days, true))
                            <pressable
                                ref="weekday-{{ $day }}"
                                @press="toggleDay({{ $day }})"
                                :press-scale="0.9"
                                a11y-label="{{ $dayName }}{{ $picked ? ', '.__('amal.today.selected') : '' }}"
                                class="w-[44] h-[44] items-center justify-center rounded-full border border-theme-gold {{ $picked ? 'bg-theme-primary' : '' }}"
                            >
                                <text class="text-xs {{ $picked ? 'text-theme-on-primary' : 'text-theme-gold-ink' }}">{{ $dayName }}</text>
                            </pressable>
                        @endforeach
                    </row>
                    @error('days')
                        <text class="text-xs text-theme-destructive">{{ $message }}</text>
                    @enderror
                @endif

                <toggle native:model="isActive" label="{{ __('amal.editor.active') }}" />

                <button ref="amal-save" label="{{ __('amal.editor.save') }}" variant="primary" @press="save" class="w-full mt-2" />

                @if ($editingId)
                    @if ($confirmingDelete)
                        <column class="w-full gap-2 rounded-lg border border-theme-destructive p-3">
                            <text class="text-sm font-semibold text-theme-destructive">{{ __('amal.editor.confirm_delete_title') }}</text>
                            <text class="text-xs text-theme-muted">{{ __('amal.editor.confirm_delete_body') }}</text>
                            <row class="w-full gap-2">
                                <button ref="amal-delete-cancel" label="{{ __('amal.editor.cancel') }}" variant="ghost" @press="cancelDelete" class="flex-1" />
                                <button ref="amal-delete-confirm" label="{{ __('amal.editor.delete') }}" variant="destructive" @press="delete" class="flex-1" />
                            </row>
                        </column>
                    @else
                        <button ref="amal-delete" label="{{ __('amal.editor.delete') }}" variant="ghost" @press="askDelete" class="w-full" />
                    @endif
                @endif
            </column>
        </scroll-view>
    </bottom-sheet>
</column>
