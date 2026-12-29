<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Router extends Model
{
    protected $fillable = [
        'location_id', 'name', 'identity', 'management_host', 'api_port',
        'api_tls_port', 'use_tls', 'routeros_version', 'model', 'status', 'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'use_tls' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function credential(): HasOne
    {
        return $this->hasOne(RouterCredential::class);
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(RouterProfile::class);
    }

    public function commands(): HasMany
    {
        return $this->hasMany(RouterCommand::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(RouterEvent::class);
    }

    public function hotspotSessions(): HasMany
    {
        return $this->hasMany(HotspotSession::class);
    }
}
