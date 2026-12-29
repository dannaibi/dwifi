<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'payment_id', 'provider', 'reference', 'provider_reference',
        'amount_kobo', 'currency', 'status', 'verified_at', 'response_digest',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
