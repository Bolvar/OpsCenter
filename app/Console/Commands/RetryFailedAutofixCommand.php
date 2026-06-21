<?php

namespace App\Console\Commands;

use App\Enums\AutomationLogAction;
use App\Enums\AutomationLogStatus;
use App\Enums\IncidentStatus;
use App\Jobs\ApplyAutofixPatchJob;
use App\Models\Incident;
use App\Services\IncidentAutomationLogService;
use Illuminate\Console\Command;

class RetryFailedAutofixCommand extends Command
{
    protected $signature = 'opscenter:retry-failed-autofix {incident_id}';

    protected $description = 'Retry autofix for an incident that previously failed';

    public function handle(IncidentAutomationLogService $logService): int
    {
        $incident = Incident::query()
            ->with(['project.automationSettings', 'aiAnalyses'])
            ->findOrFail($this->argument('incident_id'));

        $analysis = $incident->aiAnalyses()->latest()->first();

        if ($analysis === null) {
            $this->error('No AI analysis found for this incident.');

            return self::FAILURE;
        }

        if (! in_array($incident->status, [IncidentStatus::AutofixFailed, IncidentStatus::Analyzed], true)) {
            $this->warn("Incident status is {$incident->status->value}; proceeding with retry anyway.");
        }

        $logService->log(
            $incident,
            AutomationLogAction::AutofixQueued,
            AutomationLogStatus::Success,
            'Autofix retry queued via opscenter:retry-failed-autofix command.',
        );

        ApplyAutofixPatchJob::dispatch($incident->id, $analysis->id, force: true);

        $this->info("Autofix retry queued for incident #{$incident->id}.");

        return self::SUCCESS;
    }
}
