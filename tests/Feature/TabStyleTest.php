<?php

use App\Models\Setting;
use App\NativeComponents\Today;
use App\NativeLayouts\MainLayout;
use App\Support\TabStyle;
use Native\Mobile\Testing\Native;

function tabBarProps(): array
{
    return (new MainLayout)->tabBar(new Today)->toRootProps();
}

function tabBarConfiguration(): array
{
    return json_decode(tabBarProps()['tabPresentationConfiguration'], true, flags: JSON_THROW_ON_ERROR);
}

it('uses the classic bottom bar by default', function () {
    expect(TabStyle::current())->toBe(TabStyle::CLASSIC)
        ->and(tabBarProps()['tabPresentationId'])->toBe('amal:classic');
});

it('switches the bottom bar to the floating pill once chosen', function () {
    TabStyle::set(TabStyle::PILL);

    expect(Setting::get('tab_style'))->toBe('pill')
        ->and(tabBarProps()['tabPresentationId'])->toBe('amal:pill');
});

it('falls back to classic for an unknown saved style', function () {
    Setting::put('tab_style', 'sideways');

    expect(TabStyle::current())->toBe(TabStyle::CLASSIC);
});

it('ignores an unknown style when setting it', function () {
    TabStyle::set('sideways');

    expect(TabStyle::current())->toBe(TabStyle::CLASSIC);
});

it('hands the native bar both light and dark palettes and the app font', function () {
    $configuration = tabBarConfiguration();

    $keys = ['bar', 'line', 'active', 'inactive', 'tick', 'capsule', 'pill', 'on_pill', 'page'];

    expect($configuration['font'])->toBe('AnekBangla-Medium')
        ->and(array_keys($configuration['light']))->toEqualCanonicalizing($keys)
        ->and(array_keys($configuration['dark']))->toEqualCanonicalizing($keys);

    foreach (['light', 'dark'] as $mode) {
        foreach ($configuration[$mode] as $colour) {
            expect($colour)->toMatch('/^#[0-9A-F]{6}([0-9A-F]{2})?$/');
        }
    }
});

it('draws every tab with its lucide icon', function (string $label, string $icon) {
    Native::visit('/')->assertElement('bottom_nav_item', fn (array $node): bool => ($node['props']['label'] ?? null) === $label
        && ($node['props']['icon'] ?? null) === "custom:{$icon}");
})->with([
    ['আজ', 'nav-today'],
    ['সপ্তাহ', 'nav-week'],
    ['লক্ষ্য', 'nav-goals'],
    ['অর্জন', 'nav-achievements'],
    ['সেটিংস', 'nav-settings'],
]);

it('ships every tab icon as a single-colour stroke svg', function (string $name) {
    $path = resource_path("icons/{$name}.svg");

    expect($path)->toBeFile()
        ->and(file_get_contents($path))->toContain('stroke="currentColor"');
})->with(['nav-today', 'nav-week', 'nav-goals', 'nav-achievements', 'nav-settings']);

it('lets the user pick the pill bar in settings', function () {
    Native::visit('/settings')->tap('open-tab-style')->assertNavigatedTo('/settings/choose/tab');

    Native::visit('/settings/choose/tab')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'tab-style-classic'
            && str_contains($node['props']['a11y_label'] ?? '', __('amal.today.selected')))
        ->tap('tab-style-pill')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'tab-style-pill'
            && str_contains($node['props']['a11y_label'] ?? '', __('amal.today.selected')));

    expect(TabStyle::current())->toBe(TabStyle::PILL);
});
