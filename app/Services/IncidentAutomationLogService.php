<?php

namespace App\Services;

use App\Enums\AutomationLogAction;
use App\Enums\AutomationLogStatus;
use App\Models\Incident;
use App\Models\IncidentAutomationLog;

class IncidentAutomationLogService
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function log(
        Incident $incident,
        AutomationLogAction $action,
        AutomationLogStatus $status,
        ?string $message = null,
        ?array $metadata = null,
    ): IncidentAutomationLog {
        return IncidentAutomationLog::query()->create([
            'incident_id' => $incident->id,
            'action' => $action,
            'status' => $status,
            'message' => $message,
            'metadata_json' => $metadata,
            'created_at' => now(),
        ]);
    }
}
