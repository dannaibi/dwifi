<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Hash;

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

    /**
     * Fast, cryptographically strong HMAC-SHA256 digest for high-entropy CSPRNG voucher PINs.
     * Avoids slow bcrypt CPU burn when generating batches on embedded ARM routers.
     */
    public static function hashSecret(string $plain): string
    {
        return 'sha256:' . hash_hmac('sha256', strtoupper(trim($plain)), (string) config('app.key'));
    }

    /**
     * Verify a submitted voucher PIN against either fast HMAC-SHA256 or legacy bcrypt hashes.
     */
    public function verifySecret(string $plain): bool
    {
        $stored = (string) $this->secret_hash;
        $normalized = strtoupper(trim($plain));

        if (str_starts_with($stored, 'sha256:')) {
            return hash_equals($stored, self::hashSecret($normalized));
        }

        return Hash::check($normalized, $stored);
    }
}
