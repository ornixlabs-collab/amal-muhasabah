<?php

namespace App\Support;

/**
 * Theme colours for the drawn elements of amal/today-art, which take
 * "#light|#dark" pairs and pick one themselves.
 */
final class Palette
{
    public static function pair(string $token): string
    {
        return config("native-ui.theme.light.{$token}").'|'.config("native-ui.theme.dark.{$token}");
    }
}
