<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Timestamps are stored in UTC and rendered in Africa/Lagos (or configured timezone).
 */
final class LocalTime
{
    public static function format(?CarbonInterface $dt, string $format = 'Y-m-d H:i'): string
    {
        if ($dt === null) {
            return '—';
        }

        return $dt->copy()
            ->setTimezone(config('dwifi.display_timezone', 'Africa/Lagos'))
            ->format($format);
    }
}
