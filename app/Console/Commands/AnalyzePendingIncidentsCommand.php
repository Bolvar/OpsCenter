<?php

namespace App\Console\Commands;

use App\Enums\AutomationLogAction;
use App\Enums\AutomationLogStatus;
use App\Enums\IncidentStatus;
use App\Jobs\AnalyzeIncidentWithAiJob;
use App\Models\Incident;
use App\Services\IncidentAutomationEligibilityService;
use App\Services\IncidentAutomationLogService;
use Illuminate\Console\Command;

class AnalyzePendingIncidentsCommand extends Command
{
    protected $signature = 'opscenter:analyze-pending-incidents';

    protected $description = 'Queue AI analysis for pending incidents that were not processed automatically';

    public function handle(
        IncidentAutomationEligibilityService $eligibilityService,
        IncidentAutomationLogService $logService,
    ): int {
        $incidents = Incident::query()
            ->with(['project.automationSettings', 'occurrences'])
            ->whereIn('status', [IncidentStatus::New, IncidentStatus::Reopened])
            ->get();

        $queued = 0;

        foreach ($incidents as $incident) {
            $latestOccurrence = $incident->occurrences()->latest('occurred_at')->first();
            $shouldDispatch = $eligibilityService->shouldDispatchAnalysis(
                $incident,
                isNew: $incident->status === IncidentStatus::New,
                wasReopened: $incident->status === IncidentStatus::Reopened,
                commitHash: $latestOccurrence?->commit_hash,
            );

            if (! $shouldDispatch) {
                continue;
            }

            $logService->log(
                $incident,
                AutomationLogAction::AnalysisQueued,
                AutomationLogStatus::Success,
                'Analysis queued via opscenter:analyze-pending-incidents command.',
            );

            AnalyzeIncidentWithAiJob::dispatch($incident->id);
            $queued++;
        }

        $this->info("Queued {$queued} incident(s) for AI analysis.");

        return self::SUCCESS;
    }
}
