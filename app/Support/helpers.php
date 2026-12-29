<?php

use Illuminate\Support\Facades\Crypt;

if (! function_exists('decryptString')) {
    function decryptString(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return null;
        }
    }
}
