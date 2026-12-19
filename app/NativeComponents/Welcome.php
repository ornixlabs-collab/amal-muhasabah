<?php

namespace App\NativeComponents;

use Amal\Reminders\Facades\Reminders;
use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Services\HijriCalendar;
use App\Services\ReminderScheduler;
use App\Support\AppTour;
use App\Support\BanglaNumber;
use App\Support\Concerns\ChoosesPrayerLocation;
use App\Support\Onboarding;
use Illuminate\View\View;
use Native\Mobile\Edge\Layouts\Builders\NavBarOptions;
use Native\Mobile\Edge\Layouts\Builders\TabBarOptions;
use Native\Mobile\Edge\NativeComponent;

/**
 * First launch: the intention, a name for the greeting, the location for
 * prayer times, which amal to track, and notification permission.
 */
class Welcome extends NativeComponent
{
    use ChoosesPrayerLocation;

    public const STEPS = ['niyyah', 'name', 'location', 'amal', 'notify'];

    public int $step = 0;

    public string $name = '';

    public bool $askedPermission = false;

    public int $permissionPolls = 0;

    public function mount(): void
    {
        $this->name = Onboarding::name();
    }

    public function navigationOptions(): ?NavBarOptions
    {
        return NavBarOptions::make()->hidden();
    }

    public function tabBarOptions(): ?TabBarOptions
    {
        return TabBarOptions::make()->hidden();
    }

    public function next(): void
    {
        if (self::STEPS[$this->step] === 'name') {
            Onboarding::setName($this->name);
        }

        $this->step = min($this->step + 1, count(self::STEPS) - 1);
    }

    public function takeTour(): void
    {
        $this->replace(AppTour::start());
    }

    public function previous(): void
    {
        $this->step = max($this->step - 1, 0);
    }

    public function setTracked(int $id, bool $on): void
    {
        AmalItem::query()->whereKey($id)->update(['is_active' => $on]);
    }

    public function allowNotifications(): void
    {
        Reminders::requestPermission();
        $this->askedPermission = true;
        $this->permissionPolls = 0;
    }

    public function finish(): void
    {
        Onboarding::setName($this->name);
        Onboarding::complete();
        app(ReminderScheduler::class)->sync();
        $this->replace('/');
    }

    public function render(): View
    {
        $notificationsOn = Reminders::status()['notifications'];

        if ($this->askedPermission && ($notificationsOn || ++$this->permissionPolls > 20)) {
            $this->askedPermission = false;
        }

        $items = AmalItem::query()->orderBy('sort_order')->get()
            ->groupBy(fn (AmalItem $item): string => $item->category->value);

        return view('native.welcome', [
            ...$this->locationPicker(),
            'stepKey' => self::STEPS[$this->step],
            'stepLine' => __('welcome.step', ['current' => BanglaNumber::digits($this->step + 1), 'total' => BanglaNumber::digits(count(self::STEPS))]),
            'isLast' => $this->step === count(self::STEPS) - 1,
            'groups' => collect(AmalCategory::cases())
                ->filter(fn (AmalCategory $category): bool => $items->has($category->value))
                ->map(fn (AmalCategory $category): array => ['label' => $category->label(), 'items' => $items[$category->value]])
                ->values(),
            'trackedLine' => __('welcome.amal.count', ['n' => BanglaNumber::digits(AmalItem::query()->where('is_active', true)->count())]),
            'notificationsOn' => $notificationsOn,
            'hijriDay' => app(HijriCalendar::class)->forDate(now())->day,
        ]);
    }
}
