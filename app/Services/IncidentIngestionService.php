<?php

namespace App\Services;

use App\DTOs\IncidentIngestionResultDTO;
use App\DTOs\IncidentPayloadDTO;
use App\Enums\IncidentEventType;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\IncidentOccurrence;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

class IncidentIngestionService
{
    public function __construct(
        private FingerprintService $fingerprintService,
        private SanitizationService $sanitizationService,
        private IncidentAutomationDispatcherService $automationDispatcher,
    ) {}

    public function ingest(Project $project, IncidentPayloadDTO $payload): IncidentIngestionResultDTO
    {
        $normalizedMessage = $this->fingerprintService->normalizeMessage($payload->message);
        $fingerprint = $this->fingerprintService->generate(
            projectId: $project->id,
            environment: $payload->environment,
            type: $payload->type->value,
            exceptionClass: $payload->exceptionClass,
            file: $payload->file,
            line: $payload->line,
            message: $payload->message,
        );

        $sanitizedContext = $payload->context !== null
            ? $this->sanitizationService->sanitize($payload->context)
            : null;

        return DB::transaction(function () use (
            $project,
            $payload,
            $normalizedMessage,
            $fingerprint,
            $sanitizedContext,
        ) {
            $existing = Incident::query()
                ->where('project_id', $project->id)
                ->where('fingerprint', $fingerprint)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $this->appendOccurrence($existing, $payload, $sanitizedContext);
            }

            return $this->createIncident($project, $payload, $normalizedMessage, $fingerprint, $sanitizedContext);
        });
    }

    /**
     * @param  array<string, mixed>|null  $sanitizedContext
     */
    private function createIncident(
        Project $project,
        IncidentPayloadDTO $payload,
        string $normalizedMessage,
        string $fingerprint,
        ?array $sanitizedContext,
    ): IncidentIngestionResultDTO {
        $incident = Incident::query()->create([
            'project_id' => $project->id,
            'fingerprint' => $fingerprint,
            'environment' => $payload->environment,
            'type' => $payload->type,
            'category' => $payload->category,
            'severity' => $payload->severity,
            'module' => $payload->module,
            'operation' => $payload->operation,
            'message' => $payload->message,
            'normalized_message' => $normalizedMessage,
            'exception_class' => $payload->exceptionClass,
            'file' => $payload->file,
            'line' => $payload->line,
            'status' => IncidentStatus::New,
            'occurrences_count' => 1,
            'first_seen_at' => $payload->occurredAt,
            'last_seen_at' => $payload->occurredAt,
        ]);

        $occurrence = $this->storeOccurrence($incident, $payload, $sanitizedContext);

        IncidentEvent::query()->create([
            'incident_id' => $incident->id,
            'event_type' => IncidentEventType::Created,
            'to_status' => IncidentStatus::New,
            'payload' => ['occurrence_id' => $occurrence->id],
            'created_at' => now(),
        ]);

        $this->automationDispatcher->dispatchAfterIngestion(
            $incident->fresh(),
            isNew: true,
            wasReopened: false,
            commitHash: $payload->commitHash,
        );

        return new IncidentIngestionResultDTO($incident->fresh(), $occurrence, grouped: false);
    }

    /**
     * @param  array<string, mixed>|null  $sanitizedContext
     */
    private function appendOccurrence(
        Incident $incident,
        IncidentPayloadDTO $payload,
        ?array $sanitizedContext,
    ): IncidentIngestionResultDTO {
        $previousStatus = $incident->status;
        $newStatus = $previousStatus;

        if (in_array($previousStatus, [IncidentStatus::Resolved, IncidentStatus::Ignored], true)) {
            $newStatus = IncidentStatus::Reopened;
        }

        $incident->update([
            'occurrences_count' => $incident->occurrences_count + 1,
            'last_seen_at' => $payload->occurredAt,
            'status' => $newStatus,
            'severity' => $payload->severity,
            'message' => $payload->message,
        ]);

        $occurrence = $this->storeOccurrence($incident, $payload, $sanitizedContext);

        IncidentEvent::query()->create([
            'incident_id' => $incident->id,
            'event_type' => IncidentEventType::OccurrenceAdded,
            'payload' => ['occurrence_id' => $occurrence->id],
            'created_at' => now(),
        ]);

        if ($newStatus === IncidentStatus::Reopened && $previousStatus !== IncidentStatus::Reopened) {
            IncidentEvent::query()->create([
                'incident_id' => $incident->id,
                'event_type' => IncidentEventType::Reopened,
                'from_status' => $previousStatus,
                'to_status' => IncidentStatus::Reopened,
                'payload' => ['occurrence_id' => $occurrence->id],
                'created_at' => now(),
            ]);
        }

        $wasReopened = $newStatus === IncidentStatus::Reopened && $previousStatus !== IncidentStatus::Reopened;

        $this->automationDispatcher->dispatchAfterIngestion(
            $incident->fresh(),
            isNew: false,
            wasReopened: $wasReopened,
            commitHash: $payload->commitHash,
        );

        return new IncidentIngestionResultDTO($incident->fresh(), $occurrence, grouped: true);
    }

    /**
     * @param  array<string, mixed>|null  $sanitizedContext
     */
    private function storeOccurrence(
        Incident $incident,
        IncidentPayloadDTO $payload,
        ?array $sanitizedContext,
    ): IncidentOccurrence {
        return IncidentOccurrence::query()->create([
            'incident_id' => $incident->id,
            'stack_trace' => $payload->stackTrace,
            'context' => $sanitizedContext,
            'request_id' => $payload->requestId,
            'correlation_id' => $payload->correlationId,
            'commit_hash' => $payload->commitHash,
            'occurred_at' => $payload->occurredAt,
        ]);
    }
}
