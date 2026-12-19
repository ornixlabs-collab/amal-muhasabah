@use('App\Icons\Android')
@use('App\Icons\Ios')
@use('App\Support\BanglaNumber')
@use('App\Support\DateText')
@use('App\Support\Motion')
{{--
    One milestone badge. A badge unlocking now starts small and turned, then
    turns upright as it grows, with a soft gold glow behind it that fades.
    Params: status, isCelebrating, revealed, glowing.
--}}
@php
    $unlocked = $status->isUnlocked();
    $turning = $isCelebrating && ! $revealed;
    $progress = BanglaNumber::digits($status->progress);
    $target = BanglaNumber::digits($status->target);
    $label = $unlocked
        ? __('achievements.badge_a11y_unlocked', ['title' => $status->badge->title(), 'date' => DateText::day($status->unlockedOn)])
        : __('achievements.badge_a11y_locked', ['title' => $status->badge->title(), 'progress' => $progress, 'target' => $target]);
@endphp
<column
    ref="badge-{{ $status->badge->value }}"
    a11y-label="{{ $label }}"
    class="flex-1 items-center rounded-xl p-3 gap-2 {{ $unlocked ? 'bg-theme-surface border border-theme-gold' : 'bg-theme-surface border border-theme-line' }}"
>
    <stack :width="64" :height="64" class="items-center justify-center">
        @if ($isCelebrating)
            <circle
                :size="64"
                class="bg-theme-gold-light"
                :opacity="$glowing ? 0.7 : 0"
                :scale="$glowing ? 1.1 : 0.7"
                :animate-duration="Motion::ms('progress')"
                animate-easing="ease-in-out"
            />
        @endif
        @if ($unlocked)
            <column
                class="items-center justify-center"
                :rotate="$turning ? -180 : 0"
                :scale="$turning ? 0.4 : 1"
                :animate-duration="Motion::ms('progress')"
                animate-easing="ease-out"
            >
                @include('native.partials.gold-star', ['size' => 44])
            </column>
        @else
            <stack :width="44" :height="44" class="items-center justify-center">
                <circle :size="44" class="border-2 border-theme-line" />
                <icon :ios="Ios::LockFill" :android="Android::Lock" :size="18" class="text-theme-muted" />
            </stack>
        @endif
    </stack>
    <text class="text-sm font-semibold text-center {{ $unlocked ? 'text-theme-primary' : 'text-theme-ink' }}">{{ $status->badge->title() }}</text>
    <text class="text-xs text-center text-theme-muted">{{ $status->badge->description() }}</text>
    @if ($unlocked)
        @if ($isCelebrating)
            <text class="text-xs font-semibold text-theme-gold-ink">{{ __('achievements.new_badge') }}</text>
        @endif
        <text class="text-xs text-center text-theme-gold-ink">{{ __('achievements.badge_unlocked_on', ['date' => DateText::day($status->unlockedOn)]) }}</text>
    @else
        <progress-bar :value="$status->ratio()" class="w-full" />
        <text class="text-xs text-theme-muted">{{ __('achievements.badge_progress', ['progress' => $progress, 'target' => $target]) }}</text>
    @endif
</column>
