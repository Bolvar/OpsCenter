<?php

namespace App\Services;

use App\Enums\AutomationLogAction;
use App\Enums\AutomationLogStatus;
use App\Jobs\AnalyzeIncidentWithAiJob;
use App\Models\Incident;

class IncidentAutomationDispatcherService
{
    public function __construct(
        private IncidentAutomationEligibilityService $eligibilityService,
        private IncidentAutomationLogService $logService,
    ) {}

    public function dispatchAfterIngestion(
        Incident $incident,
        bool $isNew,
        bool $wasReopened,
        ?string $commitHash,
    ): void {
        if (! $this->eligibilityService->shouldDispatchAnalysis($incident, $isNew, $wasReopened, $commitHash)) {
            return;
        }

        $this->logService->log(
            $incident,
            AutomationLogAction::AnalysisQueued,
            AutomationLogStatus::Success,
            'Analysis job queued automatically after incident ingestion.',
        );

        AnalyzeIncidentWithAiJob::dispatch($incident->id);
    }
}
