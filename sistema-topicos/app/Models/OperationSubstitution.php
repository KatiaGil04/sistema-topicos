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
        'previous_date',
        'new_date',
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
            'previous_date' => 'date',
            'new_date' => 'date',
            'substituted_at' => 'datetime',
        ];
    }

    public function previousDateFormatted(): string
    {
        if ($this->previous_date) {
            return $this->previous_date->format('d/m/Y');
        }

        if ($this->type === 'fecha' && ! empty($this->outgoing_resource)) {
            return $this->outgoing_resource;
        }

        return $this->operation?->date?->format('d/m/Y') ?? '—';
    }

    public function newDateFormatted(): string
    {
        if ($this->new_date) {
            return $this->new_date->format('d/m/Y');
        }

        if ($this->type === 'fecha' && ! empty($this->incoming_resource)) {
            return $this->incoming_resource;
        }

        return $this->operation?->date?->format('d/m/Y') ?? '—';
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
