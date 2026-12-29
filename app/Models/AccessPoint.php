<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessPoint extends Model
{
    protected $fillable = [
        'location_id', 'router_id', 'name', 'vendor', 'model', 'hardware_revision',
        'management_ip', 'mac_address', 'firmware', 'mode', 'vlan_supported',
        'poe_standard', 'physical_location', 'status',
    ];

    protected function casts(): array
    {
        return ['vlan_supported' => 'boolean'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
