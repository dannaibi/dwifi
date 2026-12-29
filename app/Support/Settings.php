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
        'support_phone' => '08179371592',
        'whatsapp_phone' => '08179371592',
        'portal_banner' => '',
        'portal_welcome' => '',
        'receipt_footer' => 'Thank you for your patronage!',
        'brand_logo' => '',
        'low_stock_threshold' => '10',
    ];

    public static function whatsappUrl(?string $text = null): ?string
    {
        $raw = preg_replace('/[^0-9]/', '', (string) self::get('whatsapp_phone', self::get('support_phone', '08179371592')));
        if ($raw === '') {
            return null;
        }
        if (str_starts_with($raw, '0') && strlen($raw) === 11) {
            $raw = '234' . substr($raw, 1);
        }

        return 'https://wa.me/' . $raw . ($text ? '?text=' . rawurlencode($text) : '');
    }

    public static function all(): array
    {
        return Cache::remember('dwifi.settings', 300, function () {
            $values = self::DEFAULTS;
            $values['support_phone'] = (string) config('dwifi.support_phone', '08179371592');
            $values['whatsapp_phone'] = (string) config('dwifi.whatsapp_phone', '08179371592');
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
