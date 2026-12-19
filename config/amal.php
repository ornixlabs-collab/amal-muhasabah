<?php

use Carbon\CarbonInterface;

return [

    /*
    | The journal's week runs Saturday to Friday. Used for weekly amal and,
    | from Phase 3, the weekly grid and muhasabah.
    */
    'week_starts_on' => CarbonInterface::SATURDAY,

    // Gentle haptics on taps and saves (Settings can turn them off).
    'haptics' => true,

    /*
    | Animation durations in milliseconds. Set `reduce_motion` to true to
    | make every animated change instant (an in-app toggle comes in Phase 6;
    | Android exposes no API for the system setting).
    */
    'motion' => [
        'reduce_motion' => false,
        'check_pop' => 340,
        'progress' => 700,
        'save_feedback' => 320,
        'celebration' => 2200,
        'tour_focus' => 300,
    ],

    /*
    | Play the gold-star Lottie (codypchristian/nativephp-lottie) when every
    | amal of the day is done. The plugin's Android renderer is unverified
    | upstream; if it misbehaves, set this to false and the celebration
    | falls back to native shape animations.
    */
    'celebration' => [
        'lottie' => env('AMAL_CELEBRATION_LOTTIE', true),
        'animation' => 'resources/animations/celebration.lottie',

        /*
         * Spoken "Alhamdulillah" played once when today's list is complete.
         * Recording: "Ar-الحمد لله.ogg" by User:ArabicAudios, Wikimedia Commons,
         * CC BY-SA 3.0 (https://creativecommons.org/licenses/by-sa/3.0/).
         * Trimmed, loudness-levelled and re-encoded to AAC; the edited file is
         * shared under the same licence. Credit must appear in the app (Settings → About).
         */
        'sound' => env('AMAL_CELEBRATION_SOUND', true),
        'sound_file' => 'audio/alhamdulillah.m4a',
        'sound_volume' => 0.8,
        'sound_credit' => '"Ar-الحمد لله" — ArabicAudios, Wikimedia Commons, CC BY-SA 3.0',
    ],

    /*
    | Bottom bar colours for the amal/tab-bar presenters, per system theme.
    | bar/line: the classic bar and its top hairline; active/inactive: tab
    | icon and label; tick: the classic bar's mark over the active tab;
    | capsule: the floating pill bar; pill/on_pill: its active tab; page:
    | the ground under the floating bar. Hex in CSS #RRGGBB(AA) order.
    | Tab icons are Lucide (ISC licence), in resources/icons/nav-*.svg.
    */
    'tab_bar' => [
        'light' => [
            'bar' => '#FFFDF7',
            'line' => '#D9CFB5',
            'active' => '#0D4A3A',
            'inactive' => '#5A6962',
            'tick' => '#B8913A',
            'capsule' => '#FFFDF7',
            'pill' => '#0D4A3A',
            'on_pill' => '#FBF8F0',
            'page' => '#FBF8F0',
        ],
        'dark' => [
            'bar' => '#072A21',
            'line' => '#E3CF9829',
            'active' => '#E3CF98',
            'inactive' => '#93AEA3',
            'tick' => '#E3CF98',
            'capsule' => '#0F4234',
            'pill' => '#E3CF98',
            'on_pill' => '#0A3A2E',
            'page' => '#0A3A2E',
        ],
    ],

];
