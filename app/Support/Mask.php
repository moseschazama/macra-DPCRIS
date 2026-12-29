<?php

namespace App\Support;

class Mask
{
    public static function phone(?string $phone): string
    {
        if ($phone === null || $phone === '') {
            return '—';
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) < 4) {
            return str_repeat('•', max(0, strlen($phone) - 2)).substr($phone, -2);
        }

        return str_repeat('•', max(0, strlen($digits) - 4)).substr($digits, -4);
    }

    public static function name(?string $name): string
    {
        if ($name === null || $name === '') {
            return '—';
        }

        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $out = [];

        foreach ($parts as $part) {
            $first = mb_substr($part, 0, 1);
            $rest = mb_strlen($part) > 1 ? str_repeat('•', min(3, mb_strlen($part) - 1)) : '';
            $out[] = $first.$rest;
        }

        return implode(' ', $out);
    }

    public static function email(?string $email): string
    {
        if ($email === null || $email === '' || ! str_contains($email, '@')) {
            return '—';
        }

        [$local, $domain] = explode('@', $email, 2);

        return mb_substr($local, 0, 1).str_repeat('•', max(1, mb_strlen($local) - 1)).'@'.$domain;
    }
}
