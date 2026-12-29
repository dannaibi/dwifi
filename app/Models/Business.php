<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Business extends Model
{
    protected $fillable = [
        'name', 'legal_name', 'phone', 'email', 'logo_path',
        'currency', 'timezone', 'status',
    ];

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }
}
