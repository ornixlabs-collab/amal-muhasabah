<?php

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

        'dark' => [
            'primary' => '#E3CF98',
            'on-primary' => '#0A3A2E',

            'secondary' => '#7FB8A4',
            'on-secondary' => '#0A3A2E',

            'surface' => '#0F4637',
            'on-surface' => '#FBF8F0',

            'background' => '#0A3A2E',
            'on-background' => '#FBF8F0',

            'surface-variant' => '#155443',
            'on-surface-variant' => '#C3CFC8',

            'input-fill' => '#0F4637',
            'on-input' => '#FBF8F0',

            'outline' => '#2E6A58',
            'outline-variant' => '#1D5847',

            'destructive' => '#F08A7A',
            'on-destructive' => '#0A3A2E',

            'success' => '#7FB8A4',
            'on-success' => '#0A3A2E',

            'accent' => '#E3CF98',
            'on-accent' => '#0A3A2E',

            'gold' => '#B8913A',
            'gold-light' => '#E3CF98',
            'gold-ink' => '#E3CF98',
            'ink' => '#FBF8F0',
            'muted' => '#C3CFC8',
            'line' => '#2E6A58',
            'tint' => '#155443',
            'emerald-light' => '#7FB8A4',

            'header' => '#072C23',
            'on-header' => '#FBF8F0',

            /* The categories: icon colour, and the tint behind it. */
            'cat-fard-salah' => '#A5DBC5',
            'cat-fard-salah-tint' => '#1C5E4B',
            'cat-jumuah' => '#F2D38A',
            'cat-jumuah-tint' => '#4D4320',
            'cat-sunnah-salah' => '#E9CF8E',
            'cat-sunnah-salah-tint' => '#46502F',
            'cat-quran' => '#9FD6E3',
            'cat-quran-tint' => '#17565C',
            'cat-dhikr' => '#F3BD9F',
            'cat-dhikr-tint' => '#4C4A38',
            'cat-ilm-huquq' => '#C6C9F4',
            'cat-ilm-huquq-tint' => '#34506A',
            'cat-tazkiyah' => '#C6DD93',
            'cat-tazkiyah-tint' => '#36592F',
        ],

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
        'default' => 'NotoSansBengali-Regular',
        'bangla' => 'NotoSansBengali-Regular',
        'bangla-bold' => 'NotoSansBengali-Bold',
        'arabic' => 'Amiri-Regular',
        'arabic-bold' => 'Amiri-Bold',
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
