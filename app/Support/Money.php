<?php

namespace App\Support;

/**
 * Decimal-free integer kobo helper for NGN.
 * Store all money as integer kobo; format as Naira only in presentation.
 */
final class Money
{
    public static function formatKobo(int $kobo, string $currency = 'NGN'): string
    {
        $negative = $kobo < 0;
        $abs = abs($kobo);
        $major = intdiv($abs, 100);
        $minor = $abs % 100;

        $symbol = match (strtoupper($currency)) {
            'NGN' => '₦',
            'USD' => '$',
            default => strtoupper($currency) . ' ',
        };

        $formatted = number_format($major, 0, '.', ',');
        if ($minor > 0) {
            $formatted .= '.' . str_pad((string) $minor, 2, '0', STR_PAD_LEFT);
        }

        return ($negative ? '-' : '') . $symbol . $formatted;
    }

    public static function nairaToKobo(string|int|float $naira): int
    {
        return (int) round(((float) $naira) * 100);
    }

    public static function koboToNairaString(int $kobo): string
    {
        return number_format($kobo / 100, 2, '.', '');
    }

    public static function formatBytes(?int $bytes): string
    {
        if ($bytes === null || $bytes <= 0) {
            return 'Unlimited';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return number_format($value, $power === 0 ? 0 : 2) . ' ' . $units[$power];
    }
}
