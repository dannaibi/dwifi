<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Voucher extends Model
{
    protected $fillable = [
        'batch_id', 'package_id', 'username', 'secret_ciphertext', 'secret_hash',
        'status', 'router_provision_status', 'status_reason',
        'sold_at', 'redeemed_at', 'expires_at', 'created_by',
    ];

    protected $hidden = ['secret_ciphertext', 'secret_hash'];

    protected function casts(): array
    {
        return [
            'secret_ciphertext' => 'encrypted',
            'sold_at' => 'datetime',
            'redeemed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(VoucherBatch::class, 'batch_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function sale(): HasOne
    {
        return $this->hasOne(VoucherSale::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    public function revealSecret(): string
    {
        return (string) $this->secret_ciphertext;
    }
}
