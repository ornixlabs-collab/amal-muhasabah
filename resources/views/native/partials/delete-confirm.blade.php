{{-- Delete with a second, explicit confirmation. Params: prefix, confirming, title, body. --}}
@if ($confirming)
    <column class="w-full gap-2 rounded-lg border border-theme-destructive p-3">
        <text class="text-sm font-semibold text-theme-destructive">{{ $title }}</text>
        <text class="text-xs text-theme-muted">{{ $body }}</text>
        <row class="w-full gap-2">
            <button ref="{{ $prefix }}-delete-cancel" label="{{ __('app.cancel') }}" variant="ghost" @press="cancelDelete" class="flex-1" />
            <button ref="{{ $prefix }}-delete-confirm" label="{{ __('app.delete') }}" variant="destructive" @press="delete" class="flex-1" />
        </row>
    </column>
@else
    <button ref="{{ $prefix }}-delete" label="{{ __('app.delete') }}" variant="ghost" @press="askDelete" class="w-full" />
@endif
