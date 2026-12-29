<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Editable business settings (branding, support phone, portal text...).
 * Stored in system_settings.plain_value (never store secrets here).
 */
final class Settings
{
    public const DEFAULTS = [
        'brand_name' => 'D.WIFI',
        'brand_tagline' => 'High-Speed Wireless Internet',
        'support_phone' => '',
        'portal_banner' => '',
        'portal_welcome' => '',
        'receipt_footer' => 'Thank you for your patronage!',
        'brand_logo' => '',
        'low_stock_threshold' => '10',
    ];

    public static function all(): array
    {
        return Cache::remember('dwifi.settings', 300, function () {
            $values = self::DEFAULTS;
            $values['support_phone'] = (string) config('dwifi.support_phone');
            $values['brand_name'] = (string) config('dwifi.network_name', 'D.WIFI');

            if (! Schema::hasTable('system_settings')) {
                return $values;
            }

            foreach (SystemSetting::whereNull('location_id')->get() as $row) {
                if ($row->plain_value !== null && $row->plain_value !== '') {
                    $values[$row->setting_key] = $row->plain_value;
                }
            }

            return $values;
        });
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(string $key, ?string $value, ?int $userId = null): void
    {
        $row = SystemSetting::whereNull('location_id')->where('setting_key', $key)->first()
            ?? new SystemSetting(['location_id' => null, 'setting_key' => $key]);
        $row->plain_value = $value;
        $row->updated_by = $userId;
        $row->save();

        Cache::forget('dwifi.settings');
    }

    public static function logoUrl(): ?string
    {
        $path = self::get('brand_logo');

        return $path ? '/storage/' . ltrim($path, '/') : null;
    }
}
