<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Package extends Model
{
    protected $fillable = [
        'location_id', 'code', 'name', 'description', 'price_kobo', 'currency',
        'validity_type', 'validity_value', 'validity_start_mode', 'time_model',
        'data_limit_bytes', 'device_limit', 'redemption_expiry_hours',
        'expiry_behaviour', 'available_online', 'available_cashier', 'version', 'status',
    ];

    protected function casts(): array
    {
        return [
            'available_online' => 'boolean',
            'available_cashier' => 'boolean',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(PackageProfile::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function formattedPrice(): string
    {
        return Money::formatKobo((int) $this->price_kobo, $this->currency);
    }

    public function formattedValidity(): string
    {
        $unit = strtolower($this->validity_type);
        if ($this->validity_value === 1) {
            $unit = rtrim($unit, 's');
        }

        return $this->validity_value . ' ' . $unit;
    }

    public function formattedQuota(): string
    {
        return Money::formatBytes($this->data_limit_bytes);
    }

    public function formattedSpeed(): string
    {
        if (! $this->profile) {
            return 'Standard';
        }
        $down = round($this->profile->download_kbps / 1000, 1);
        $up = round($this->profile->upload_kbps / 1000, 1);

        return "{$down}/{$up} Mbps";
    }
}
