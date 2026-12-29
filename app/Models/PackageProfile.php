<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageProfile extends Model
{
    protected $fillable = [
        'package_id', 'download_kbps', 'upload_kbps', 'router_profile_name', 'burst_config_json',
    ];

    protected function casts(): array
    {
        return ['burst_config_json' => 'array'];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
