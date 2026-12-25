<?php

namespace App\NativeComponents;

use Amal\Reminders\Events\AdhanFinished;
use Amal\Reminders\Facades\Reminders;
use Amal\Reminders\Reminders as RemindersPlugin;
use App\Enums\ReminderKind;
use App\Models\AmalItem;
use App\Models\Reminder;
use App\Services\JumuahService;
use App\Services\ReminderPlanner;
use App\Services\ReminderScheduler;
use App\Support\BanglaNumber;
use App\Support\Concerns\LoadsWithSkeleton;
use App\Support\DateText;
use App\Support\Preferences;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Attributes\On;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * Every reminder and the Tahajjud alarm: on/off, when, and custom
 * reminders for any amal. Shows what Android still needs to allow for
 * them to arrive on time, with a button to fix each.
 */
#[Lazy]
class ReminderSettings extends NativeComponent
{
    use LoadsWithSkeleton;

    /** Minutes after Fajr / Asr the adhkar reminders may ring. */
    public const ADHKAR_OFFSETS = [0, 10, 15, 20, 30, 45, 60];

    /** Minutes before Jumuah or Maghrib for the Friday reminders. */
    public const JUMUAH_OFFSETS = [15, 30, 45, 60, 90];

    /** Permission checks shown, in order; each matches a system settings page. */
    public const CHECKS = ['notifications', 'exact', 'full_screen', 'battery'];

    private const CLOCK = '/^([01]\d|2[0-3]):[0-5]\d$/';

    /** Watching for the answer to the notification permission prompt. */
    public bool $awaitingPermission = false;

    public int $awaitedPolls = 0;

    /** The adhan being listened to, one of RemindersPlugin::ADHANS. */
    public ?string $playingAdhan = null;

    public bool $adhanFailed = false;

    public function navTitle(): string
    {
        return __('reminders.title');
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function onResume(): void
    {
        // Back from a system settings page: the status is re-read on render.
        $this->awaitingPermission = false;
    }

    public function setEnabled(int $id, bool $on): void
    {
        $this->update($id, ['enabled' => $on]);
    }

    /** Adhan or the usual notification tone at prayer times. */
    public function setAdhan(bool $on): void
    {
        Preferences::setFlag('adhan', $on);
        app(ReminderScheduler::class)->sync();
    }

    /**
     * Listen to an adhan, or stop it when it is the one playing.
     *
     * @param  int  $index  position in RemindersPlugin::ADHANS
     */
    public function toggleAdhan(int $index): void
    {
        $adhan = RemindersPlugin::ADHANS[$index] ?? null;

        if ($adhan === null) {
            return;
        }

        if ($this->playingAdhan === $adhan) {
            $this->stopAdhan();

            return;
        }

        $playing = Reminders::playAdhan($adhan);
        $this->playingAdhan = $playing ? $adhan : null;
        $this->adhanFailed = ! $playing;
    }

    #[On(AdhanFinished::class)]
    public function adhanFinished(string $adhan = ''): void
    {
        if ($this->playingAdhan === $adhan) {
            $this->playingAdhan = null;
        }
    }

    public function unmount(): void
    {
        $this->stopAdhan();
        parent::unmount();
    }

    private function stopAdhan(): void
    {
        if ($this->playingAdhan !== null) {
            Reminders::stopAdhan();
            $this->playingAdhan = null;
        }
    }

    public function setOffset(int $id, string $label): void
    {
        $reminder = Reminder::query()->find($id);

        if ($reminder === null) {
            return;
        }

        foreach ($this->offsetsFor($reminder) as $minutes) {
            if ($this->offsetLabel($reminder, $minutes) === $label) {
                $this->update($id, ['offset_minutes' => $minutes]);

                return;
            }
        }
    }

    public function setTime(int $id, ?string $time): void
    {
        if ($time !== null && preg_match(self::CLOCK, $time) === 1) {
            $this->update($id, ['time' => $time]);
        }
    }

    public function setTahajjudMode(int $index): void
    {
        $mode = ['auto', 'fixed'][$index] ?? null;
        $tahajjud = Reminder::query()->where('kind', ReminderKind::Tahajjud)->first();

        if ($mode !== null && $tahajjud !== null) {
            $this->update($tahajjud->id, ['mode' => $mode]);
        }
    }

    public function addCustom(string $label): void
    {
        $item = AmalItem::activeInJournalOrder()->first(fn (AmalItem $item): bool => $item->name === $label);

        if ($item === null) {
            return;
        }

        Reminder::query()->create([
            'key' => 'custom.'.((int) Reminder::query()->max('id') + 1),
            'kind' => ReminderKind::Custom,
            'amal_item_id' => $item->id,
            'enabled' => true,
            'time' => '07:00',
            'sort_order' => (int) Reminder::query()->max('sort_order') + 1,
        ]);
        app(ReminderScheduler::class)->sync();
    }

    public function deleteCustom(int $id): void
    {
        Reminder::query()->whereKey($id)->where('kind', ReminderKind::Custom)->delete();
        app(ReminderScheduler::class)->sync();
    }

    public function allowNotifications(): void
    {
        Reminders::requestPermission();
        $this->awaitingPermission = true;
        $this->awaitedPolls = 0;
    }

    /** Redrawn by the poll while the permission prompt is open. */
    public function checkPermission(): void
    {
        $this->awaitedPolls++;

        if ($this->awaitedPolls > 20 || Reminders::status()['notifications']) {
            $this->awaitingPermission = false;
            app(ReminderScheduler::class)->sync();
        }
    }

    /**
     * @param  int  $index  position in self::CHECKS
     */
    public function openSystem(int $index): void
    {
        $target = self::CHECKS[$index] ?? null;

        if ($target !== null) {
            Reminders::openSettings($target);
        }
    }

    protected function skeleton(): string
    {
        return 'list';
    }

    public function render(): View
    {
        if ($this->awaitingPermission) {
            $this->checkPermission();
        }

        $reminders = ReminderPlanner::ordered();
        $status = Reminders::status();
        $tahajjud = $reminders->first(fn (Reminder $reminder): bool => $reminder->kind === ReminderKind::Tahajjud);

        return view('native.reminder-settings', [
            ...$this->entrance(),
            'status' => $status,
            'checks' => self::CHECKS,
            'needsAttention' => in_array(false, $status, true),
            'prayers' => $reminders->filter(fn (Reminder $reminder): bool => $reminder->kind === ReminderKind::Prayer)->values(),
            'tahajjud' => $tahajjud,
            'adhan' => Preferences::flag('adhan'),
            'adhans' => RemindersPlugin::ADHANS,
            'tahajjudNext' => $this->nextTahajjud($tahajjud),
            'daily' => $this->ofKinds($reminders, [ReminderKind::MorningAdhkar, ReminderKind::EveningAdhkar, ReminderKind::Bedtime, ReminderKind::NightlyMuhasabah]),
            'fasting' => $this->ofKinds($reminders, [ReminderKind::WeeklyMuhasabah, ReminderKind::SunnahFast, ReminderKind::WhiteDays]),
            'jumuah' => $this->ofKinds($reminders, [ReminderKind::JumuahKahf, ReminderKind::JumuahLeave, ReminderKind::JumuahDua]),
            'jumuahOn' => app(JumuahService::class)->isOn(),
            'custom' => $this->ofKinds($reminders, [ReminderKind::Custom]),
            'amalOptions' => AmalItem::activeInJournalOrder()->map(fn (AmalItem $item): string => $item->name)->values()->all(),
            'offsetOptions' => fn (Reminder $reminder): array => array_map(fn (int $minutes): string => $this->offsetLabel($reminder, $minutes), $this->offsetsFor($reminder)),
            'offsetLabel' => fn (Reminder $reminder): string => $this->offsetLabel($reminder, $reminder->offset_minutes),
        ]);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function update(int $id, array $changes): void
    {
        $reminder = Reminder::query()->find($id);

        if ($reminder !== null) {
            $reminder->update($changes);
            app(ReminderScheduler::class)->sync();
        }
    }

    /**
     * @return list<int>
     */
    private function offsetsFor(Reminder $reminder): array
    {
        return match (true) {
            $reminder->kind === ReminderKind::Prayer => Reminder::OFFSETS,
            $reminder->kind->isJumuah() => self::JUMUAH_OFFSETS,
            default => self::ADHKAR_OFFSETS,
        };
    }

    private function offsetLabel(Reminder $reminder, int $minutes): string
    {
        if ($minutes === 0) {
            return __('reminders.at_time');
        }

        $key = $reminder->kind === ReminderKind::Prayer || $reminder->kind->isJumuah() ? 'reminders.before' : 'reminders.after';

        return __($key, ['m' => BanglaNumber::digits($minutes)]);
    }

    /**
     * @param  Collection<int, Reminder>  $reminders
     * @param  list<ReminderKind>  $kinds
     * @return Collection<int, Reminder>
     */
    private function ofKinds(Collection $reminders, array $kinds): Collection
    {
        return $reminders->filter(fn (Reminder $reminder): bool => in_array($reminder->kind, $kinds, true))->values();
    }

    private function nextTahajjud(?Reminder $tahajjud): ?string
    {
        if ($tahajjud === null || ! $tahajjud->enabled) {
            return null;
        }

        $now = CarbonImmutable::instance(Date::now());
        $next = collect(app(ReminderPlanner::class)->plan($now, 2))
            ->first(fn ($item): bool => str_starts_with($item->id, $tahajjud->key.'@'));

        return $next === null ? null : __('reminders.tahajjud_next', ['time' => DateText::weekday($next->at).', '.DateText::time($next->at)]);
    }
}
