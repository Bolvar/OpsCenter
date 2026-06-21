<?php

namespace App\Jobs;

use App\Enums\AutomationLogAction;
use App\Enums\AutomationLogStatus;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentAiAnalysis;
use App\Services\GitService;
use App\Services\IncidentAutomationEligibilityService;
use App\Services\IncidentAutomationLogService;
use App\Services\IncidentStatusService;
use App\Services\PatchSecurityValidatorService;
use App\Services\PreCommitValidationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApplyAutofixPatchJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public int $incidentId,
        public int $analysisId,
        public bool $force = false,
    ) {}

    public function handle(
        IncidentAutomationEligibilityService $eligibilityService,
        IncidentAutomationLogService $logService,
        IncidentStatusService $statusService,
        PatchSecurityValidatorService $patchValidator,
        GitService $gitService,
        PreCommitValidationService $preCommitValidator,
    ): void {
        $incident = Incident::query()->with(['project.automationSettings'])->findOrFail($this->incidentId);
        $analysis = IncidentAiAnalysis::query()->findOrFail($this->analysisId);

        $check = $eligibilityService->canAutofix($incident, $analysis, $this->force);
        if (! $check['eligible']) {
            $logService->log(
                $incident,
                AutomationLogAction::AutofixFailed,
                AutomationLogStatus::Skipped,
                $check['reason'],
            );

            return;
        }

        $statusService->changeStatus($incident, IncidentStatus::AutofixQueued);
        $statusService->changeStatus($incident->fresh(), IncidentStatus::AutofixApplying);

        $logService->log(
            $incident,
            AutomationLogAction::AutofixQueued,
            AutomationLogStatus::Success,
            'Autofix job started.',
        );

        $project = $incident->project;

        try {
            $logService->log($incident, AutomationLogAction::PatchValidationStarted, AutomationLogStatus::Success);

            $patchCheck = $patchValidator->validate(
                $analysis->patch ?? '',
                $project->automationSettings,
            );

            if (! $patchCheck['valid']) {
                throw new \RuntimeException($patchCheck['reason'] ?? 'Patch validation failed.');
            }

            $repoResult = $gitService->cloneOrUpdate($project);
            $gitService->checkout($project, $repoResult['path'], $analysis->commit_hash_used);
            $autofixBranch = $gitService->prepareAutofixBranch($project, $repoResult['path']);

            $gitService->applyPatch($repoResult['path'], $analysis->patch ?? '');
            $logService->log(
                $incident,
                AutomationLogAction::PatchApplied,
                AutomationLogStatus::Success,
                'Patch applied to working tree.',
            );

            $modifiedPhpFiles = $gitService->getModifiedPhpFiles($repoResult['path']);
            $validation = $preCommitValidator->validate($repoResult['path'], $modifiedPhpFiles);

            foreach ($validation['messages'] as $message) {
                $logService->log(
                    $incident,
                    str_starts_with($message, 'Warning:')
                        ? AutomationLogAction::ValidationPassed
                        : ($validation['passed'] ? AutomationLogAction::ValidationPassed : AutomationLogAction::ValidationFailed),
                    str_starts_with($message, 'Warning:') ? AutomationLogStatus::Warning : AutomationLogStatus::Success,
                    $message,
                );
            }

            if (! $validation['passed']) {
                throw new \RuntimeException('Pre-commit validations failed.');
            }

            $commitMessage = sprintf(
                'fix(opscenter): autofix for incident #%d - %s',
                $incident->id,
                mb_substr($incident->message, 0, 72),
            );

            $commitHash = $gitService->commit($repoResult['path'], $commitMessage);
            $logService->log(
                $incident,
                AutomationLogAction::CommitCreated,
                AutomationLogStatus::Success,
                "Commit {$commitHash} created.",
                ['commit_hash' => $commitHash],
            );

            $pushResult = $gitService->pushAutofixBranch($project, $repoResult['path']);
            $logService->log(
                $incident,
                AutomationLogAction::PushCompleted,
                AutomationLogStatus::Success,
                $pushResult,
            );

            $incident->update([
                'autofix_branch' => $autofixBranch,
                'autofix_commit_hash' => $commitHash,
                'autofix_push_result' => $pushResult,
            ]);

            $statusService->changeStatus($incident->fresh(), IncidentStatus::AutofixCommitted);
        } catch (Throwable $e) {
            Log::error('ApplyAutofixPatchJob failed', [
                'incident_id' => $incident->id,
                'error' => $e->getMessage(),
            ]);

            $logService->log(
                $incident,
                AutomationLogAction::AutofixFailed,
                AutomationLogStatus::Failed,
                $e->getMessage(),
            );

            $statusService->changeStatus($incident->fresh(), IncidentStatus::AutofixFailed);
        }
    }
}
