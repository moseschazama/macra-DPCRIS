<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;

class PiiHasher
{
    public function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '00265')) {
            $digits = '0'.substr($digits, 5);
        } elseif (str_starts_with($digits, '265')) {
            $digits = '0'.substr($digits, 3);
        }

        return $digits;
    }

    public function normalizeEmail(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    public function hashPhone(?string $phone): string
    {
        return hash_hmac('sha256', 'phone:'.$this->normalizePhone($phone), $this->key());
    }

    public function hashEmail(?string $email): string
    {
        return hash_hmac('sha256', 'email:'.$this->normalizeEmail($email), $this->key());
    }

    public function encrypt(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Crypt::encryptString(trim($value));
    }

    public function decrypt(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Crypt::decryptString($value);
    }

    public function hashCsv(array $row): string
    {
        return hash('sha256', (string) json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function key(): string
    {
        return (string) config('app.key');
    }
}
