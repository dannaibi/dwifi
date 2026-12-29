<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterCredential extends Model
{
    protected $fillable = ['router_id', 'username', 'encrypted_secret', 'secret_version', 'rotated_at'];

    protected $hidden = ['encrypted_secret'];

    protected function casts(): array
    {
        return [
            'encrypted_secret' => 'encrypted',
            'rotated_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
