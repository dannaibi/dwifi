<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankTransfer extends Model
{
    protected $fillable = [
        'payment_id', 'bank_name', 'sender_name', 'sender_account_masked',
        'transfer_reference', 'claimed_at', 'claimed_by', 'reviewed_by',
        'verified_by', 'verified_at', 'evidence_path', 'rejection_reason', 'status',
    ];

    protected function casts(): array
    {
        return [
            'claimed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function claimer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
