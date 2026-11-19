<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

if (! function_exists('temporary_password')) {
    function temporary_password(): string
    {
        return Str::password(12, letters: true, numbers: true, symbols: false);
    }
}

if (! function_exists('send_temporary_password_mail')) {
    /**
     * Send the temporary-password mailable. Returns false on transport failure (logged).
     */
    function send_temporary_password_mail(string $email, string $plainPassword, string $context = 'new_account'): bool
    {
        try {
            \Illuminate\Support\Facades\Mail::to($email)->send(
                new \App\Mail\TemporaryPasswordMail($plainPassword, $context, $email)
            );

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Temporary password email failed', [
                'email_fingerprint' => hash('sha256', mb_strtolower(trim($email))),
                'context' => $context,
                'exception_class' => $e::class,
            ]);

            return false;
        }
    }
}
