<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    protected $fillable = ['personnel_group_id', 'start_date', 'end_date', 'driver_id', 'assistant_one_id', 'assistant_two_id', 'weekdays', 'notes', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'weekdays' => 'array'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PersonnelGroup::class, 'personnel_group_id');
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(ScheduleChange::class)->latest();
    }
}
