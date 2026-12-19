<?php

namespace Amal\Splash;

/**
 * The loading screen is drawn before PHP runs, so what it needs to know is
 * left on the phone for the next launch.
 */
class Splash
{
    /** With $still the loading screen only fades, for "reduce motion". */
    public function keepStill(bool $still): void
    {
        if (function_exists('nativephp_call')) {
            nativephp_call('Splash.KeepStill', json_encode(['still' => $still]));
        }
    }
}
