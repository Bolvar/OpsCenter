<?php

namespace App\Models;

use Database\Factories\IncidentOccurrenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentOccurrence extends Model
{
    /** @use HasFactory<IncidentOccurrenceFactory> */
    use HasFactory;

    protected $fillable = [
        'incident_id',
        'stack_trace',
        'context',
        'request_id',
        'correlation_id',
        'commit_hash',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}
