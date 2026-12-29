<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = ['code', 'name', 'method_type', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
