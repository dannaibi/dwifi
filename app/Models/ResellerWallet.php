<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerWallet extends Model
{
    protected $fillable = ['reseller_id', 'balance_kobo', 'status'];

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }
}
