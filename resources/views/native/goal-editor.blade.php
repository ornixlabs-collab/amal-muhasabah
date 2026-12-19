@use('App\Support\Entrance')
@use('App\Support\BanglaNumber')
<stack class="w-full h-full bg-theme-background">
<scroll-view ref="goal-editor" class="w-full h-full bg-theme-background">
    <column ref="enter-0" class="w-full p-4 gap-4" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @include('native.partials.entrance-poll')
        @if ($missing)
            <text ref="goal-missing" class="text-sm text-theme-muted">{{ __('goals.not_found') }}</text>
        @else
            <outlined-text-input native:model="title" label="{{ __('goals.fields.title') }}" max-length="120" class="w-full" />
            <select ref="goal-category" :options="$categoryOptions" value="{{ $categoryLabel }}" label="{{ __('goals.fields.category') }}" @change="setCategory" />

            <row class="w-full gap-3">
                <date-picker native:model="startDate" mode="date" label="{{ __('goals.fields.start_date') }}" confirm-label="{{ __('app.save') }}" cancel-label="{{ __('app.cancel') }}" class="flex-1" />
                <date-picker native:model="endDate" mode="date" label="{{ __('goals.fields.end_date') }}" placeholder="{{ __('goals.no_end') }}" clearable clear-label="{{ __('app.delete') }}" confirm-label="{{ __('app.save') }}" cancel-label="{{ __('app.cancel') }}" class="flex-1" />
            </row>

            <select ref="goal-status" :options="$statusOptions" value="{{ $statusLabel }}" label="{{ __('goals.fields.status') }}" @change="setStatus" />

            <column class="w-full gap-1">
                <text class="text-sm text-theme-muted">{{ __('goals.fields.progress', ['percent' => BanglaNumber::digits($progressPercent).'%']) }}</text>
                <slider native:model.blur="progress" :min="0" :max="100" :step="5" a11y-label="{{ __('goals.fields.progress', ['percent' => BanglaNumber::digits($progressPercent).'%']) }}" class="w-full" />
            </column>

            <outlined-text-input native:model="plan" label="{{ __('goals.fields.plan') }}" multiline min-lines="3" max-length="2000" class="w-full" />
            <outlined-text-input native:model="obstacles" label="{{ __('goals.fields.obstacles') }}" multiline min-lines="3" max-length="2000" class="w-full" />

            @include('native.partials.save-button', ['ref' => 'goal-save', 'feedback' => $feedback])

            @unless ($isNew)
                @include('native.partials.delete-confirm', ['prefix' => 'goal', 'confirming' => $confirmingDelete, 'title' => __('goals.confirm_delete_title'), 'body' => __('goals.confirm_delete_body')])
            @endunless
        @endif
    </column>
</scroll-view>
@include('native.partials.save-ribbon', ['feedback' => $feedback, 'title' => __('goals.saved')])
</stack>
