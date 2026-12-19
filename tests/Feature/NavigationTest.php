<?php

use App\NativeComponents\Achievements;
use App\NativeComponents\Goals;
use App\NativeComponents\Settings;
use App\NativeComponents\Today;
use App\NativeComponents\Week;
use App\NativeLayouts\MainLayout;
use Native\Mobile\Edge\Layouts\Builders\Tab;
use Native\Mobile\Testing\Native;

dataset('tabs', [
    'today' => ['/', Today::class, 'আজ'],
    'week' => ['/week', Week::class, 'সপ্তাহ'],
    'goals' => ['/goals', Goals::class, 'লক্ষ্য'],
    'achievements' => ['/achievements', Achievements::class, 'অর্জন'],
    'settings' => ['/settings', Settings::class, 'সেটিংস'],
]);

it('shows all five bengali tabs in order on every tab screen', function (string $uri, string $screen) {
    $visit = Native::visit($uri)
        ->assertScreen($screen)
        ->assertHasTabBar()
        ->assertTabBarVisible();

    foreach (['আজ', 'সপ্তাহ', 'লক্ষ্য', 'অর্জন', 'সেটিংস'] as $label) {
        $visit->assertHasTab($label);
    }
})->with('tabs');

it('marks the tab of the current screen as active', function (string $uri, string $screen, string $label) {
    Native::visit($uri)->assertTabActive($label);
})->with('tabs');

it('gives every tab a unique ascii id because bengali labels slugify to the same id', function () {
    $tabs = (new MainLayout)->tabBar(new Today)->getTabs();

    $ids = array_map(fn (Tab $tab): string => $tab->getId(), $tabs);

    expect($ids)->toBe(['today', 'week', 'goals', 'achievements', 'settings']);
});

it('hides the nav bar on today because it draws its own mihrab header', function () {
    Native::visit('/')->assertNavBarHidden();
});

it('shows the bengali title in the page on the other tab screens, with the top bar hidden like today', function (string $uri, string $title) {
    // Every tab hides the bar, so switching tabs never shows or hides it and nothing jumps.
    Native::visit($uri)->assertNavBarHidden();
    Native::visit($uri)->wait(0.2)
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'screen-title')
        ->assertSee($title);
})->with([
    ['/week', 'সাপ্তাহিক হিসাব'],
    ['/goals', 'পরিকল্পনা ও লক্ষ্য'],
    ['/achievements', 'অর্জন ও মাইলফলক'],
    ['/settings', 'সেটিংস'],
]);

it('keeps every tab screen free of accessibility violations', function (string $uri) {
    Native::visit($uri)->assertAccessible();
})->with('tabs');
