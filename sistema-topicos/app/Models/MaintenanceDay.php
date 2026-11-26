<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MaintenanceDay extends Model
{
    protected $fillable = [
        'maintenance_schedule_id',
        'date',
        'observation',
        'image',
        'executed',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'executed' => 'boolean',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'maintenance_schedule_id');
    }

    public function status(): string
    {
        if ($this->executed === null) {
            return 'pending';
        }

        return $this->executed ? 'done' : 'not_done';
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('storage/'.$this->image) : null;
    }

    public function deleteWithImage(): void
    {
        if ($this->image) {
            Storage::disk('public')->delete($this->image);
        }

        $this->delete();
    }
}
