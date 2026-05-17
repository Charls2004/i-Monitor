<?php

use Illuminate\Support\Facades\Storage;

if (! function_exists('storage_public_url')) {
    /**
     * Public URL for a file on the "public" disk (stored under storage/app/public).
     */
    function storage_public_url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $path = str_replace('\\', '/', $path);

        return '/storage/'.ltrim($path, '/');
    }
}

if (! function_exists('storage_public_exists')) {
    function storage_public_exists(?string $path): bool
    {
        return filled($path) && Storage::disk('public')->exists($path);
    }
}
