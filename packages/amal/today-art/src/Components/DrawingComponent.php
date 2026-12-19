<?php

namespace Amal\TodayArt\Components;

use Native\Mobile\Edge\Components\Native\NativeBladeComponent;

/**
 * Backs the <x-native-amal-…> aliases NativePHP registers from the manifest;
 * the app's views use the short tags, such as <amal-ring />.
 */
abstract class DrawingComponent extends NativeBladeComponent {}
