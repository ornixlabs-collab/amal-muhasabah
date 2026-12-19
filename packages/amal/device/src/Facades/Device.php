<?php

namespace Amal\Device\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool locate()
 * @method static bool pickFile(array $mimeTypes = [])
 * @method static bool saveFile(string $path, string $name, string $mimeType = 'application/json')
 * @method static bool sharePdf(string $title, string $name, array $report)
 *
 * @see \Amal\Device\Device
 */
class Device extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Amal\Device\Device::class;
    }
}
