<?php

namespace App\Models;

use Database\Factories\IncidentTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncidentType extends Model
{
    /** @use HasFactory<IncidentTypeFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'suggested_urgency',
        'status',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * Determine if this type has registered incidents.
     */
    public function hasIncidents(): bool
    {
        return $this->incidents()->exists();
    }

    /**
     * Incidencias registradas de este tipo.
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }
}
