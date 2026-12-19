@use('App\Support\Entrance')
<stack class="w-full h-full bg-theme-background">
<scroll-view ref="achievement-editor" class="w-full h-full bg-theme-background">
    <column ref="enter-0" class="w-full p-4 gap-4" :opacity="Entrance::opacity($entering)" :translate-y="Entrance::shift($entering)" :animate-duration="Entrance::ms(0)" animate-easing="ease-out">
        @include('native.partials.entrance-poll')
        @if ($missing)
            <text ref="achievement-missing" class="text-sm text-theme-muted">{{ __('achievements.not_found') }}</text>
        @else
            <date-picker native:model="date" mode="date" max="{{ $today }}" label="{{ __('achievements.fields.date') }}" confirm-label="{{ __('app.save') }}" cancel-label="{{ __('app.cancel') }}" class="w-full" />
            <outlined-text-input native:model="title" label="{{ __('achievements.fields.title') }}" max-length="120" class="w-full" />
            <select ref="achievement-category" :options="$categoryOptions" value="{{ $categoryLabel }}" label="{{ __('achievements.fields.category') }}" @change="setCategory" />
            <outlined-text-input native:model="lesson" label="{{ __('achievements.fields.lesson') }}" multiline min-lines="3" max-length="2000" class="w-full" />

            @include('native.partials.save-button', ['ref' => 'achievement-save', 'feedback' => $feedback])

            @unless ($isNew)
                @include('native.partials.delete-confirm', ['prefix' => 'achievement', 'confirming' => $confirmingDelete, 'title' => __('achievements.confirm_delete_title'), 'body' => __('achievements.confirm_delete_body')])
            @endunless
        @endif
    </column>
</scroll-view>
@include('native.partials.save-ribbon', ['feedback' => $feedback, 'title' => __('achievements.saved')])
</stack>
