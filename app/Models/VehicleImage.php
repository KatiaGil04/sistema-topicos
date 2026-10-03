<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleImage extends Model
{
    protected $table = 'vehicleimages';

    protected $fillable = [
        'vehicle_id',
        'image',     // ruta relativa dentro del disco "public"
        'profile',   // true = imagen principal (de perfil) del vehículo
        'position',
    ];

    protected function casts(): array
    {
        return [
            'profile' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
