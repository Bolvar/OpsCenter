<?php

namespace App\Models;

use App\Enums\AutomationLogAction;
use App\Enums\AutomationLogStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentAutomationLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'incident_id',
        'action',
        'status',
        'message',
        'metadata_json',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'action' => AutomationLogAction::class,
            'status' => AutomationLogStatus::class,
            'metadata_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}
