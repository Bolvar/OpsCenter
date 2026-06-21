<?php

namespace App\Jobs;

use App\Contracts\AiAnalysisService;
use App\DTOs\CodeContextDTO;
use App\Enums\AutomationLogAction;
use App\Enums\AutomationLogStatus;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentAiAnalysis;
use App\Services\CodeContextExtractorService;
use App\Services\GitService;
use App\Services\IncidentAutomationEligibilityService;
use App\Services\IncidentAutomationLogService;
use App\Services\IncidentStatusService;
use App\Services\SanitizationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyzeIncidentWithAiJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public int $incidentId,
        public bool $force = false,
    ) {}

    public function handle(
        IncidentAutomationEligibilityService $eligibilityService,
        IncidentAutomationLogService $logService,
        IncidentStatusService $statusService,
        GitService $gitService,
        CodeContextExtractorService $contextExtractor,
        SanitizationService $sanitizationService,
        AiAnalysisService $aiService,
    ): void {
        $incident = Incident::query()->with(['project.automationSettings'])->findOrFail($this->incidentId);

        $check = $eligibilityService->canAnalyze($incident, ignoreStatus: true);
        if (! $check['eligible']) {
            $logService->log(
                $incident,
                AutomationLogAction::AiAnalysisFailed,
                AutomationLogStatus::Skipped,
                $check['reason'],
            );

            return;
        }

        $statusService->changeStatus($incident, IncidentStatus::QueuedForAnalysis);
        $statusService->changeStatus($incident->fresh(), IncidentStatus::Analyzing);

        $project = $incident->project;
        $latestOccurrence = $incident->occurrences()->latest('occurred_at')->first();
        $commitHash = $latestOccurrence?->commit_hash;

        try {
            $logService->log($incident, AutomationLogAction::AiAnalysisStarted, AutomationLogStatus::Success);

            $repoResult = $gitService->cloneOrUpdate($project);
            $logService->log(
                $incident,
                AutomationLogAction::RepositoryCloned,
                AutomationLogStatus::Success,
                $repoResult['cloned'] ? 'Repository cloned.' : 'Repository updated.',
            );

            $branchUsed = $gitService->checkout($project, $repoResult['path'], $commitHash);
            $logService->log(
                $incident,
                AutomationLogAction::RepositoryCheckout,
                AutomationLogStatus::Success,
                "Checked out {$branchUsed}.",
            );

            $codeContext = $contextExtractor->extract($repoResult['path'], $incident);
            $sanitizedSnippet = $sanitizationService->sanitize($codeContext->snippet);
            $codeContext = new CodeContextDTO(
                targetFile: $codeContext->targetFile,
                targetLine: $codeContext->targetLine,
                snippet: is_string($sanitizedSnippet) ? $sanitizedSnippet : $codeContext->snippet,
                metadata: $codeContext->metadata,
            );

            $logService->log(
                $incident,
                AutomationLogAction::CodeContextExtracted,
                AutomationLogStatus::Success,
                "Extracted context from {$codeContext->targetFile}.",
            );

            $analysisResult = $aiService->analyze($incident, $codeContext);

            $analysis = IncidentAiAnalysis::query()->create([
                'incident_id' => $incident->id,
                'probable_cause' => $analysisResult->probableCause,
                'technical_explanation' => $analysisResult->technicalExplanation,
                'proposed_solution' => $analysisResult->proposedSolution,
                'patch' => $analysisResult->patch,
                'risk' => $analysisResult->risk,
                'recommended_tests' => $analysisResult->recommendedTests,
                'code_context' => $codeContext->toStorageString(),
                'commit_hash_used' => $commitHash,
                'branch_used' => $branchUsed,
                'model_used' => config('opscenter.ai.model'),
                'success' => $analysisResult->success,
                'error_message' => $analysisResult->errorMessage,
            ]);

            $incident->update([
                'last_analyzed_at' => now(),
                'last_analysis_commit_hash' => $commitHash,
            ]);

            if (! $analysisResult->success) {
                $logService->log(
                    $incident,
                    AutomationLogAction::AiAnalysisFailed,
                    AutomationLogStatus::Failed,
                    $analysisResult->errorMessage,
                );
                $statusService->changeStatus($incident->fresh(), IncidentStatus::Analyzed);

                return;
            }

            $logService->log(
                $incident,
                AutomationLogAction::AiAnalysisCompleted,
                AutomationLogStatus::Success,
                'AI analysis completed successfully.',
            );

            $statusService->changeStatus($incident->fresh(), IncidentStatus::Analyzed);

            $autofixCheck = $eligibilityService->canAutofix($incident->fresh(), $analysis);
            if ($autofixCheck['eligible']) {
                ApplyAutofixPatchJob::dispatch($incident->id, $analysis->id);
            } elseif ($autofixCheck['reason'] !== null) {
                $logService->log(
                    $incident,
                    AutomationLogAction::AutofixQueued,
                    AutomationLogStatus::Skipped,
                    $autofixCheck['reason'],
                );
            }
        } catch (Throwable $e) {
            Log::error('AnalyzeIncidentWithAiJob failed', [
                'incident_id' => $incident->id,
                'error' => $e->getMessage(),
            ]);

            $logService->log(
                $incident,
                AutomationLogAction::AiAnalysisFailed,
                AutomationLogStatus::Failed,
                $e->getMessage(),
            );

            $statusService->changeStatus($incident->fresh(), IncidentStatus::Analyzed);
        }
    }
}
