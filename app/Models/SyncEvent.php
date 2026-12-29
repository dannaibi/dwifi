<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncEvent extends Model
{
    protected $fillable = [
        'event_uuid', 'node_uuid', 'sequence_no', 'entity_type', 'entity_id',
        'event_type', 'payload_version', 'payload_json', 'status',
        'attempts', 'last_error', 'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'synced_at' => 'datetime',
        ];
    }
}
