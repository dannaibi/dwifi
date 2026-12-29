<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterProfile extends Model
{
    protected $fillable = [
        'router_id', 'name', 'rate_limit', 'session_timeout',
        'idle_timeout', 'shared_users', 'status',
    ];

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
