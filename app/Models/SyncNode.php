<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncNode extends Model
{
    protected $fillable = [
        'node_uuid', 'name', 'location_id', 'role',
        'last_sync_at', 'last_sequence_no', 'status', 'software_version',
    ];

    protected function casts(): array
    {
        return ['last_sync_at' => 'datetime'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
