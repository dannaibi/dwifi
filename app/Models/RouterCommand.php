<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterCommand extends Model
{
    protected $fillable = [
        'router_id', 'command_uuid', 'command_type', 'payload_encrypted',
        'status', 'attempts', 'last_error', 'requested_by', 'queued_at', 'completed_at',
    ];

    protected $hidden = ['payload_encrypted'];

    protected function casts(): array
    {
        return [
            'payload_encrypted' => 'encrypted:array',
            'queued_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
