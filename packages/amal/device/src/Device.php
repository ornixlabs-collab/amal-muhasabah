<?php

namespace Amal\Device;

/**
 * PHP side of the amal/device plugin. Both calls answer later with an
 * event (LocationFound / LocationFailed, FilePicked); off the device they
 * do nothing.
 */
class Device
{
    public function locate(): bool
    {
        return $this->call('AmalDevice.Locate', []);
    }

    /**
     * @param  list<string>  $mimeTypes
     */
    public function pickFile(array $mimeTypes = ['application/json', 'text/plain', 'application/octet-stream']): bool
    {
        return $this->call('AmalDevice.PickFile', ['types' => $mimeTypes]);
    }

    /**
     * Ask where to save a copy of $path (an app file), suggesting $name.
     */
    public function saveFile(string $path, string $name, string $mimeType = 'application/json'): bool
    {
        return $this->call('AmalDevice.SaveFile', ['path' => $path, 'name' => $name, 'mime' => $mimeType]);
    }

    public function shareText(string $title, string $text): bool
    {
        return $this->call('AmalDevice.ShareText', ['title' => $title, 'text' => $text]);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function call(string $method, array $params): bool
    {
        if (! function_exists('nativephp_call')) {
            return false;
        }

        nativephp_call($method, json_encode($params));

        return true;
    }
}
