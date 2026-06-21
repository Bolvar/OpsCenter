<?php

namespace App\Services;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentAiAnalysis;
use App\Models\Project;
use App\Models\ProjectAutomationSetting;
use Illuminate\Support\Carbon;

class IncidentAutomationEligibilityService
{
    /**
     * @return array{eligible: bool, reason: string|null}
     */
    public function canAnalyze(Incident $incident, bool $ignoreStatus = false): array
    {
        $project = $incident->project;
        $settings = $this->resolveSettings($project);

        if ($settings === null || ! $settings->ai_enabled) {
            return ['eligible' => false, 'reason' => 'AI is not enabled for this project.'];
        }

        if (! $project->hasRepositoryConfigured()) {
            return ['eligible' => false, 'reason' => 'Project repository is not configured.'];
        }

        if (! $ignoreStatus && ! in_array($incident->status, [IncidentStatus::New, IncidentStatus::Reopened], true)) {
            return ['eligible' => false, 'reason' => 'Incident status does not allow analysis.'];
        }

        if (! $incident->hasFileAndLine()) {
            return ['eligible' => false, 'reason' => 'Incident is missing file and line.'];
        }

        if (! in_array($incident->type->value, $settings->allowedIncidentTypes(), true)) {
            return ['eligible' => false, 'reason' => 'Incident type is not allowed for AI analysis.'];
        }

        return ['eligible' => true, 'reason' => null];
    }

    public function shouldDispatchAnalysis(Incident $incident, bool $isNew, bool $wasReopened, ?string $commitHash): bool
    {
        if (! $this->passesBaseAnalysisRequirements($incident)) {
            return false;
        }

        if ($isNew || $wasReopened) {
            return true;
        }

        if ($incident->status->isClosed() || $incident->status === IncidentStatus::Ignored) {
            return false;
        }

        $settings = $this->resolveSettings($incident->project);
        $hasAnalysis = $incident->aiAnalyses()->exists();

        if (! $hasAnalysis) {
            return true;
        }

        if ($commitHash !== null && $commitHash !== $incident->last_analysis_commit_hash) {
            return true;
        }

        if ($incident->last_analyzed_at === null) {
            return true;
        }

        $intervalHours = $settings?->reanalysis_interval_hours ?? 24;
        $threshold = Carbon::parse($incident->last_analyzed_at)->addHours($intervalHours);

        return now()->gte($threshold);
    }

    private function passesBaseAnalysisRequirements(Incident $incident): bool
    {
        $project = $incident->project;
        $settings = $this->resolveSettings($project);

        if ($settings === null || ! $settings->ai_enabled) {
            return false;
        }

        if (! $project->hasRepositoryConfigured()) {
            return false;
        }

        if (! $incident->hasFileAndLine()) {
            return false;
        }

        return in_array($incident->type->value, $settings->allowedIncidentTypes(), true);
    }

    /**
     * @return array{eligible: bool, reason: string|null}
     */
    public function canAutofix(Incident $incident, IncidentAiAnalysis $analysis, bool $ignoreDailyLimit = false): array
    {
        $project = $incident->project;
        $settings = $this->resolveSettings($project);

        if ($settings === null || ! $settings->autofix_enabled) {
            return ['eligible' => false, 'reason' => 'Autofix is not enabled for this project.'];
        }

        if ($incident->status === IncidentStatus::Ignored) {
            return ['eligible' => false, 'reason' => 'Incident is ignored.'];
        }

        if (! $incident->hasFileAndLine()) {
            return ['eligible' => false, 'reason' => 'Incident is missing file and line.'];
        }

        $blockedTypes = config('opscenter.default_blocked_autofix_types', []);
        if (in_array($incident->type->value, $blockedTypes, true)) {
            return ['eligible' => false, 'reason' => 'Incident type is blocked from autofix.'];
        }

        if ($incident->severity === IncidentSeverity::Critical && ! $settings->allow_critical_autofix) {
            return ['eligible' => false, 'reason' => 'Critical severity autofix is not allowed.'];
        }

        if (! $analysis->hasValidPatch()) {
            return ['eligible' => false, 'reason' => 'No valid patch was generated.'];
        }

        $risk = $analysis->riskLevel();
        if ($risk !== null && ! $risk->isAutofixAllowed()) {
            return ['eligible' => false, 'reason' => 'Patch risk level is too high for automatic autofix.'];
        }

        if (! $ignoreDailyLimit && $this->dailyAutofixLimitReached($project, $settings)) {
            return ['eligible' => false, 'reason' => 'Daily autofix limit reached for this project.'];
        }

        return ['eligible' => true, 'reason' => null];
    }

    public function dailyAutofixLimitReached(Project $project, ?ProjectAutomationSetting $settings = null): bool
    {
        $settings ??= $this->resolveSettings($project);
        $max = $settings?->max_daily_autofixes ?? 10;

        $count = $project->incidents()
            ->where('status', IncidentStatus::AutofixCommitted)
            ->where('updated_at', '>=', now()->startOfDay())
            ->count();

        return $count >= $max;
    }

    public function resolveSettings(Project $project): ?ProjectAutomationSetting
    {
        return $project->automationSettings;
    }
}
