<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $fillable = [
        'location_id', 'customer_id', 'package_id', 'order_no', 'amount_kobo',
        'currency', 'method_id', 'status', 'idempotency_key',
        'customer_phone', 'customer_email', 'fulfilled_voucher_id', 'settled_at',
    ];

    protected function casts(): array
    {
        return ['settled_at' => 'datetime'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'method_id');
    }

    public function fulfilledVoucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'fulfilled_voucher_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function bankTransfer(): HasOne
    {
        return $this->hasOne(BankTransfer::class);
    }

    public function manualPayment(): HasOne
    {
        return $this->hasOne(ManualPayment::class);
    }

    public function formattedAmount(): string
    {
        return Money::formatKobo((int) $this->amount_kobo, $this->currency);
    }
}
