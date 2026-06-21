<?php

namespace App\Enums;

enum AutomationLogAction: string
{
    case IncidentReceived = 'incident_received';
    case AnalysisQueued = 'analysis_queued';
    case RepositoryCloned = 'repository_cloned';
    case RepositoryCheckout = 'repository_checkout';
    case CodeContextExtracted = 'code_context_extracted';
    case AiAnalysisStarted = 'ai_analysis_started';
    case AiAnalysisCompleted = 'ai_analysis_completed';
    case AiAnalysisFailed = 'ai_analysis_failed';
    case AutofixQueued = 'autofix_queued';
    case PatchValidationStarted = 'patch_validation_started';
    case PatchApplied = 'patch_applied';
    case ValidationPassed = 'validation_passed';
    case ValidationFailed = 'validation_failed';
    case CommitCreated = 'commit_created';
    case PushCompleted = 'push_completed';
    case AutofixFailed = 'autofix_failed';

    public function label(): string
    {
        return match ($this) {
            self::IncidentReceived => 'Incident Received',
            self::AnalysisQueued => 'Analysis Queued',
            self::RepositoryCloned => 'Repository Cloned',
            self::RepositoryCheckout => 'Repository Checkout',
            self::CodeContextExtracted => 'Code Context Extracted',
            self::AiAnalysisStarted => 'AI Analysis Started',
            self::AiAnalysisCompleted => 'AI Analysis Completed',
            self::AiAnalysisFailed => 'AI Analysis Failed',
            self::AutofixQueued => 'Autofix Queued',
            self::PatchValidationStarted => 'Patch Validation Started',
            self::PatchApplied => 'Patch Applied',
            self::ValidationPassed => 'Validation Passed',
            self::ValidationFailed => 'Validation Failed',
            self::CommitCreated => 'Commit Created',
            self::PushCompleted => 'Push Completed',
            self::AutofixFailed => 'Autofix Failed',
        };
    }
}
