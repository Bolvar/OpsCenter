<?php

namespace App\Services;

use App\Enums\IncidentEventType;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class IncidentStatusService
{
    public function changeStatus(Incident $incident, IncidentStatus $newStatus, ?User $user = null, ?string $note = null): Incident
    {
        return DB::transaction(function () use ($incident, $newStatus, $user, $note) {
            $previousStatus = $incident->status;

            if ($previousStatus === $newStatus) {
                return $incident;
            }

            $incident->update(['status' => $newStatus]);

            IncidentEvent::query()->create([
                'incident_id' => $incident->id,
                'user_id' => $user?->id,
                'event_type' => IncidentEventType::StatusChanged,
                'from_status' => $previousStatus,
                'to_status' => $newStatus,
                'payload' => $note ? ['note' => $note] : null,
                'created_at' => now(),
            ]);

            if ($user) {
                Log::info('Incident status changed', [
                    'incident_id' => $incident->id,
                    'user_id' => $user->id,
                    'from' => $previousStatus->value,
                    'to' => $newStatus->value,
                ]);
            }

            return $incident->fresh();
        });
    }
}
