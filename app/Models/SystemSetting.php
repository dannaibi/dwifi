<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = [
        'location_id', 'setting_key', 'encrypted_value', 'plain_value', 'updated_by',
    ];

    protected $hidden = ['encrypted_value'];

    protected function casts(): array
    {
        return ['encrypted_value' => 'encrypted'];
    }
}
