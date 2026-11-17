<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverProfile extends Model
{
    use HasFactory;

    protected $table = 'driver_profiles';

    /**
     * Categorías de licencia de conducir (MTC - Perú).
     *
     * @var list<string>
     */
    public const LICENSE_CATEGORIES = [
        'A-I', 'A-IIa', 'A-IIb', 'A-IIIa', 'A-IIIb', 'A-IIIc',
        'B-I', 'B-IIa', 'B-IIb', 'B-IIc',
    ];

    protected $fillable = [
        'personnel_id',
        'license_number',
        'license_category',
        'license_issue_date',
        'license_expiration_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'license_issue_date' => 'date',
            'license_expiration_date' => 'date',
        ];
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
