<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerTransaction extends Model
{
    protected $fillable = ['reseller_id', 'type', 'amount_kobo', 'reference', 'notes'];

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }
}
