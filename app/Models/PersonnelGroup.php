<?php

namespace App\Models;

use Database\Factories\PersonnelGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonnelGroup extends Model
{
    /** @use HasFactory<PersonnelGroupFactory> */
    use HasFactory;

    protected $fillable = ['name', 'zone', 'shift', 'route_name', 'vehicle', 'driver_id', 'assistant_one_id', 'assistant_two_id', 'weekdays', 'is_active'];

    protected function casts(): array
    {
        return ['weekdays' => 'array', 'is_active' => 'boolean'];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'driver_id');
    }

    public function assistantOne(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'assistant_one_id');
    }

    public function assistantTwo(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'assistant_two_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }
}
