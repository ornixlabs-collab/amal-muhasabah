<?php

namespace App\Support;

use App\Models\Setting;
use Native\Mobile\Edge\TailwindParser;
use Native\Mobile\UI\Theme;

/**
 * The colours of dark mode, chosen in Settings. Each is built from seven
 * colours (page, card, raised, line, text, muted text, gold) plus the
 * done and error colours; the theme tokens are derived from them, so the
 * four looks differ only in their base and never in which token does what.
 *
 * GARDEN is the default, and config/native-ui.php takes its dark block from
 * here, so the colours live in one place.
 */
final class DarkTheme
{
    /** A: the brand's emerald, deepened almost to black. */
    public const GARDEN = 'garden';

    /** B: the night sky's navy ink, carried down the page. */
    public const MIDNIGHT = 'midnight';

    /** E: between the two, the sea-blue of the sky before Fajr. */
    public const PREDAWN = 'predawn';

    /** F: warm brown-black, like oud wood. */
    public const OUD = 'oud';

    public const SUPPORTED = [self::GARDEN, self::MIDNIGHT, self::PREDAWN, self::OUD];

    public const SETTING = 'dark_theme';

    /**
     * page, card, raised, line, quiet line, text, muted, gold, deep gold,
     * done, error, ink on gold, icon tint, header.
     *
     * @var array<string, array{page: string, card: string, raised: string, line: string, quiet: string, text: string, muted: string, gold: string, deep: string, done: string, error: string, ink: string, tint: string, header: string}>
     */
    private const BASES = [
        self::GARDEN => [
            'page' => '#081C17', 'card' => '#0E2721', 'raised' => '#15342C', 'line' => '#24453B', 'quiet' => '#1A3830',
            'text' => '#F2EDE1', 'muted' => '#A9BAB1', 'gold' => '#E6C987', 'deep' => '#C9A867',
            'done' => '#86C4AC', 'error' => '#F09482', 'ink' => '#0A1F19', 'tint' => '#163A30', 'header' => '#05140F',
        ],
        self::MIDNIGHT => [
            'page' => '#0A1220', 'card' => '#111B2C', 'raised' => '#182439', 'line' => '#28364D', 'quiet' => '#1D2A3E',
            'text' => '#F2EEE4', 'muted' => '#A6AFBE', 'gold' => '#E8C989', 'deep' => '#C9A86A',
            'done' => '#7FC4A6', 'error' => '#F2968A', 'ink' => '#0A1220', 'tint' => '#1A2A40', 'header' => '#070D18',
        ],
        self::PREDAWN => [
            'page' => '#08161D', 'card' => '#0E2028', 'raised' => '#142B34', 'line' => '#223D47', 'quiet' => '#19323C',
            'text' => '#F1EEE6', 'muted' => '#A7B8BD', 'gold' => '#E7CB8F', 'deep' => '#C4A35E',
            'done' => '#85C8B0', 'error' => '#F2988A', 'ink' => '#08161D', 'tint' => '#163540', 'header' => '#051017',
        ],
        self::OUD => [
            'page' => '#14100C', 'card' => '#1C1712', 'raised' => '#251F18', 'line' => '#3A3126', 'quiet' => '#2E271E',
            'text' => '#F4ECDD', 'muted' => '#B8AD9C', 'gold' => '#E7C88C', 'deep' => '#C29E58',
            'done' => '#8CC5A8', 'error' => '#EE9483', 'ink' => '#14100C', 'tint' => '#2C251C', 'header' => '#0E0B08',
        ],
    ];

    /** The chosen look, read from config: apply() loads it there at boot. */
    public static function current(): string
    {
        return self::resolve(config('amal.dark_theme', self::GARDEN));
    }

    public static function set(string $name): void
    {
        $name = self::resolve($name);
        Setting::put(self::SETTING, $name);
        config(['amal.dark_theme' => $name]);
        self::use($name);
    }

    /**
     * Bring the saved choice into the theme at boot. The default is already
     * the config's dark block, so it costs nothing.
     */
    public static function apply(): void
    {
        $name = self::resolve(Preferences::read(self::SETTING, self::GARDEN));
        config(['amal.dark_theme' => $name]);

        if ($name !== self::GARDEN) {
            self::use($name);
        }
    }

    /**
     * Load a look into the theme. Theme classes are parsed once and cached,
     * so the cache is dropped too, or screens keep the old look's colours.
     */
    private static function use(string $name): void
    {
        Theme::merge(['dark' => self::palette($name)]);
        TailwindParser::clearCache();
    }

    /**
     * A look's page colour and gold, for its swatch in Settings.
     *
     * @return array{page: string, gold: string, line: string}
     */
    public static function swatch(string $name): array
    {
        $base = self::BASES[self::resolve($name)];

        return ['page' => $base['page'], 'gold' => $base['gold'], 'line' => $base['line']];
    }

    /**
     * Every dark theme token of a look.
     *
     * @return array<string, string>
     */
    public static function palette(string $name): array
    {
        $b = self::BASES[self::resolve($name)];

        return [
            'primary' => $b['gold'], 'on-primary' => $b['ink'],
            'secondary' => $b['done'], 'on-secondary' => $b['ink'],
            'surface' => $b['card'], 'on-surface' => $b['text'],
            'background' => $b['page'], 'on-background' => $b['text'],
            'surface-variant' => $b['raised'], 'on-surface-variant' => $b['muted'],
            'input-fill' => $b['card'], 'on-input' => $b['text'],
            'outline' => $b['line'], 'outline-variant' => $b['quiet'],
            'destructive' => $b['error'], 'on-destructive' => $b['ink'],
            'success' => $b['done'], 'on-success' => $b['ink'],
            'accent' => $b['gold'], 'on-accent' => $b['ink'],
            'gold' => $b['deep'], 'gold-light' => $b['gold'], 'gold-ink' => $b['gold'],
            'ink' => $b['text'], 'muted' => $b['muted'], 'line' => $b['line'], 'tint' => $b['raised'],
            'emerald-light' => $b['done'],
            'header' => $b['header'], 'on-header' => $b['text'],
            // Categories keep their place by icon shape; colour stays in two families, gold and done.
            'cat-fard-salah' => $b['done'], 'cat-fard-salah-tint' => $b['tint'],
            'cat-jumuah' => $b['gold'], 'cat-jumuah-tint' => $b['tint'],
            'cat-sunnah-salah' => $b['gold'], 'cat-sunnah-salah-tint' => $b['tint'],
            'cat-quran' => $b['done'], 'cat-quran-tint' => $b['tint'],
            'cat-dhikr' => $b['gold'], 'cat-dhikr-tint' => $b['tint'],
            'cat-ilm-huquq' => $b['muted'], 'cat-ilm-huquq-tint' => $b['tint'],
            'cat-tazkiyah' => $b['done'], 'cat-tazkiyah-tint' => $b['tint'],
        ];
    }

    /**
     * The bottom bar's dark colours for a look: the header's ink for the
     * bar, the card for its capsule, gold for what is active.
     *
     * @return array<string, string>
     */
    public static function tabBar(string $name): array
    {
        $b = self::BASES[self::resolve($name)];

        return [
            'bar' => $b['header'], 'line' => $b['gold'].'29',
            'active' => $b['gold'], 'inactive' => $b['muted'], 'tick' => $b['gold'],
            'capsule' => $b['card'], 'pill' => $b['gold'], 'on_pill' => $b['ink'],
            'page' => $b['page'],
        ];
    }

    private static function resolve(mixed $name): string
    {
        return in_array($name, self::SUPPORTED, true) ? $name : self::GARDEN;
    }
}
