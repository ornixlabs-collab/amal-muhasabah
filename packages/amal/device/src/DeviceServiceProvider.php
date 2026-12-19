<?php

namespace Amal\Device;

use Illuminate\Support\ServiceProvider;

class DeviceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Device::class, fn (): Device => new Device);
    }
}
