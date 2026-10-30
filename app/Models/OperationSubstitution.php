<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationSubstitution extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'operation_id',
        'change_reason_id',
        'type',
        'outgoing_resource',
        'incoming_resource',
        'reason',
        'description',
        'authorized_by',
        'substituted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'substituted_at' => 'datetime',
        ];
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    public function changeReason(): BelongsTo
    {
        return $this->belongsTo(ChangeReason::class, 'change_reason_id');
    }
}
