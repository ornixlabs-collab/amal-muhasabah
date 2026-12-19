<?php

namespace Amal\SoftHaptics;

/**
 * Short, low-intensity haptic patterns. The phone's own "touch feedback"
 * setting still applies, so a user who turned it off feels nothing.
 */
class SoftHaptics
{
    public const STYLES = ['tick', 'select', 'success', 'celebrate'];

    /**
     * Play one pattern. Returns false off-device or for an unknown style.
     */
    public function play(string $style): bool
    {
        if (! in_array($style, self::STYLES, true) || ! function_exists('nativephp_call')) {
            return false;
        }

        $result = nativephp_call('SoftHaptics.Play', json_encode(['style' => $style]));
        $decoded = is_string($result) ? json_decode($result, true) : null;

        return (bool) ($decoded['data']['played'] ?? $decoded['played'] ?? false);
    }
}
