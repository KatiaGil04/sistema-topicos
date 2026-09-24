<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    protected $attributes = [
        'status' => 'active',
    ];
}
