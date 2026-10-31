<?php

namespace App\Models;

use Database\Factories\HolidayFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Holiday extends Model
{
    /** @use HasFactory<HolidayFactory> */
    use HasFactory;

    protected $fillable = ['date', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['date' => 'date', 'is_active' => 'boolean'];
    }

    public function setDateAttribute(Carbon|string $value): void
    {
        $this->attributes['date'] = Carbon::parse($value)->toDateString();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeActiveOn(Builder $query, Carbon|string $date): Builder
    {
        return $query->whereDate('date', $date)->where('is_active', true);
    }
}
