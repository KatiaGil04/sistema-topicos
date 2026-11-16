<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentHistory extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'incident_id',
        'user_id',
        'from_status',
        'to_status',
        'comment',
    ];

    /**
     * Incidencia asociada.
     */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    /**
     * Usuario que registró el cambio de estado.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
