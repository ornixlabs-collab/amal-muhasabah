<?php

use App\Support\DarkTheme;

/**
 * Amal Muhasabah — central theme.
 *
 * Every color, radius, font and spacing value the app uses lives here.
 * Palette is taken from the printed journal. Two text-safe variants were
 * added because the journal's muted gray and gold fail WCAG AA (4.5:1) as
 * body text on cream: use `muted` / `gold-ink` for text, and keep `gold`
 * and `line` for borders, fills, bullets and decoration.
 *
 * Blade: bg-theme-{token}, text-theme-{token}, border-theme-{token},
 * opacity via bg-theme-gold/20. PHP: theme('gold'), config('native-ui.spacing.screen').
 */
return [

    'theme' => [
        'light' => [
            'primary' => '#0D4A3A',
            'on-primary' => '#FBF8F0',

            'secondary' => '#16654F',
            'on-secondary' => '#FBF8F0',

            'surface' => '#FFFDF7',
            'on-surface' => '#1D2A25',

            'background' => '#FBF8F0',
            'on-background' => '#1D2A25',

            'surface-variant' => '#F1ECE0',
            'on-surface-variant' => '#5A6962',

            'input-fill' => '#FFFDF7',
            'on-input' => '#1D2A25',

            'outline' => '#D9CFB5',
            'outline-variant' => '#E9E2CF',

            'destructive' => '#A33A2B',
            'on-destructive' => '#FFFFFF',

            'success' => '#16654F',
            'on-success' => '#FBF8F0',

            'accent' => '#B8913A',
            'on-accent' => '#1D2A25',

            /* Journal palette, app-specific tokens. */
            'gold' => '#B8913A',
            'gold-light' => '#E3CF98',
            'gold-ink' => '#8A6A22',
            'ink' => '#1D2A25',
            'muted' => '#5A6962',
            'line' => '#D9CFB5',
            'tint' => '#F1ECE0',
            'emerald-light' => '#16654F',

            /* Mihrab header card: stays emerald in both modes. */
            'header' => '#0D4A3A',
            'on-header' => '#FBF8F0',

            /* The categories: icon colour, and the tint behind it. */
            'cat-fard-salah' => '#0D4A3A',
            'cat-fard-salah-tint' => '#DDEBE3',
            'cat-jumuah' => '#8A5A12',
            'cat-jumuah-tint' => '#F7E9C4',
            'cat-sunnah-salah' => '#7A5A14',
            'cat-sunnah-salah-tint' => '#F5E8C6',
            'cat-quran' => '#1D5C6B',
            'cat-quran-tint' => '#DAEBEE',
            'cat-dhikr' => '#8A4526',
            'cat-dhikr-tint' => '#F6E3D6',
            'cat-ilm-huquq' => '#44497F',
            'cat-ilm-huquq-tint' => '#E4E5F3',
            'cat-tazkiyah' => '#4C6420',
            'cat-tazkiyah-tint' => '#E8EED4',
        ],

        // Dark mode's colours come from the chosen look (Settings); this is the default, A.
        'dark' => DarkTheme::palette(DarkTheme::GARDEN),

        'radius-sm' => 6,
        'radius-md' => 12,
        'radius-lg' => 16,
        'radius-full' => 9999,

        /* Bengali glyphs need a little more size than Latin to read comfortably. */
        'font-sm' => 14,
        'font-md' => 16,
        'font-lg' => 20,
        'font-xl' => 26,
    ],

    /*
    | Bundled faces live in resources/fonts. `default` applies app-wide;
    | font-medium / font-semibold / font-bold pick the sibling weight files.
    */
    'fonts' => [
        'default' => 'AnekBangla-Regular',
        'bangla' => 'AnekBangla-Regular',
        'bangla-bold' => 'AnekBangla-Bold',
        'arabic' => 'UthmanicHafs',
    ],

    /*
    | App-owned spacing scale (dp). Read in Blade as arbitrary Tailwind
    | values, e.g. class="p-[{{ config('native-ui.spacing.screen') }}]",
    | or via the matching utility named in each comment.
    */
    'spacing' => [
        'screen' => 16,      // p-4: page gutter
        'card' => 16,        // p-4: card padding
        'stack' => 12,       // gap-3: between cards
        'inline' => 8,       // gap-2: within a row
        'touch-target' => 48, // min hit area, Android 48dp
    ],

];
