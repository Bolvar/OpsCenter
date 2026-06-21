<?php

namespace App\Models;

use App\Enums\IncidentEventType;
use App\Enums\IncidentStatus;
use Database\Factories\IncidentEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentEvent extends Model
{
    /** @use HasFactory<IncidentEventFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'incident_id',
        'user_id',
        'event_type',
        'from_status',
        'to_status',
        'payload',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => IncidentEventType::class,
            'from_status' => IncidentStatus::class,
            'to_status' => IncidentStatus::class,
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
