<?php

namespace Amal\TodayArt;

/**
 * PHP side of the home-screen widgets (next prayer, one-line strip). The
 * phone keeps the last data it was given and draws both widgets from it,
 * moving on to the next prayer by itself; off the device this does nothing.
 */
class HomeWidgets
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): bool
    {
        if (! function_exists('nativephp_call')) {
            return false;
        }

        nativephp_call('TodayArt.UpdateWidgets', json_encode(['data' => json_encode($data)]));

        return true;
    }
}
