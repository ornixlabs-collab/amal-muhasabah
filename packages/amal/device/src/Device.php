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

    /** Put $text on the clipboard. */
    public function copyText(string $text, string $label = ''): bool
    {
        return $this->call('AmalDevice.CopyText', ['text' => $text, 'label' => $label]);
    }

    /** Open the phone's location switch. */
    public function openLocationSettings(): bool
    {
        return $this->call('AmalDevice.OpenLocationSettings', ['page' => 'location']);
    }

    /** Open this app's page in the phone's settings, where permissions are. */
    public function openAppSettings(): bool
    {
        return $this->call('AmalDevice.OpenLocationSettings', ['page' => 'app']);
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

    /**
     * Draw $report as a PDF called $name and open the share sheet with it.
     * False when it could not be made.
     *
     * @param  array<string, mixed>  $report  as App\Services\ReportExporter describes it
     */
    public function sharePdf(string $title, string $name, array $report): bool
    {
        if (! function_exists('nativephp_call')) {
            return false;
        }

        $result = nativephp_call('AmalDevice.SharePdf', json_encode(['title' => $title, 'name' => $name, 'report' => $report], JSON_UNESCAPED_UNICODE));
        $decoded = is_string($result) ? json_decode($result, true) : null;

        return is_array($decoded) && (($decoded['data'] ?? $decoded)['shared'] ?? false) === true;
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
