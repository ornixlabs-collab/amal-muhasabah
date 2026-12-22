<?php

namespace App\NativeLayouts;

use App\NativeComponents\Achievements;
use App\NativeComponents\Goals;
use App\NativeComponents\Settings;
use App\NativeComponents\Today;
use App\NativeComponents\Week;
use App\Support\TabStyle;
use Native\Mobile\Edge\Layouts\Builders\NavBar;
use Native\Mobile\Edge\Layouts\Builders\Tab;
use Native\Mobile\Edge\Layouts\Builders\TabBar;
use Native\Mobile\Edge\Layouts\NativeLayout;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Icon\Icon;

/**
 * Shared chrome for the five main tabs: a quiet emerald-on-cream nav bar
 * and the bottom navigation (আজ · সপ্তাহ · লক্ষ্য · অর্জন · সেটিংস), drawn
 * natively by the amal/tab-bar plugin in the style chosen in Settings, with
 * Lucide icons. The colours below remain for the system bar it falls back to.
 */
class MainLayout extends NativeLayout
{
    /** Tab roots show no back button; pushed screens (e.g. the amal editor) do. */
    private const TAB_SCREENS = [Today::class, Week::class, Goals::class, Achievements::class, Settings::class];

    protected ?string $font = 'NotoSansBengali-Medium';

    public function navBar(NativeComponent $screen): ?NavBar
    {
        return NavBar::make()
            ->title($screen->navTitle())
            ->back(! in_array($screen::class, self::TAB_SCREENS, true))
            ->backgroundColor(theme('background'))
            ->textColor(theme('primary'))
            ->elevation(0);
    }

    public function tabBar(NativeComponent $screen): ?TabBar
    {
        return TabBar::make()
            ->activeColor(theme('primary'))
            ->backgroundColor(theme('surface'))
            ->textColor(theme('muted'))
            ->labelVisibility('labeled')
            ->presentation(TabStyle::presentation(), TabStyle::configuration((string) $this->font))
            ->add($this->tab('today', '/'))
            ->add($this->tab('week', '/week'))
            ->add($this->tab('goals', '/goals'))
            ->add($this->tab('achievements', '/achievements'))
            ->add($this->tab('settings', '/settings'));
    }

    /**
     * Bengali labels all slugify to "_", so every tab gets an explicit ASCII id.
     * Its icon is resources/icons/nav-{key}.svg.
     */
    private function tab(string $key, string $url): Tab
    {
        return Tab::link(__("app.tabs.{$key}"), $url, icon: Icon::custom("nav-{$key}"))
            ->id($key)
            ->ref("tab-{$key}");
    }
}
