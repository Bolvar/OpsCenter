<?php

namespace Tests\Feature;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Jobs\AnalyzeIncidentWithAiJob;
use App\Jobs\ApplyAutofixPatchJob;
use App\Models\Incident;
use App\Models\IncidentAiAnalysis;
use App\Models\Project;
use App\Models\ProjectAutomationSetting;
use App\Services\ApiKeyService;
use App\Services\GitService;
use App\Services\IncidentAutomationEligibilityService;
use App\Services\IncidentAutomationLogService;
use App\Services\IncidentStatusService;
use App\Services\PatchSecurityValidatorService;
use App\Services\PreCommitValidationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeGitService;
use Tests\TestCase;

class IncidentAutomationTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private string $rawApiKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(GitService::class, new FakeGitService);

        $this->project = Project::factory()->create([
            'gitlab_repository_url' => 'https://gitlab.example.com/group/repo.git',
            'gitlab_default_branch' => 'main',
            'autofix_branch' => 'autofix',
        ]);

        ProjectAutomationSetting::factory()->create([
            'project_id' => $this->project->id,
            'ai_enabled' => true,
            'autofix_enabled' => true,
        ]);

        $result = app(ApiKeyService::class)->create($this->project, 'Automation Test Key');
        $this->rawApiKey = $result['raw_key'];
    }

    public function test_new_incident_auto_dispatches_analysis_job(): void
    {
        Queue::fake();

        $this->postIncident();

        Queue::assertPushed(AnalyzeIncidentWithAiJob::class, function (AnalyzeIncidentWithAiJob $job) {
            return $job->incidentId === Incident::first()->id;
        });
    }

    public function test_reopened_incident_triggers_analysis(): void
    {
        Queue::fake();

        $first = $this->postIncident();
        $incidentId = $first->json('incident_id');

        Incident::query()->whereKey($incidentId)->update(['status' => IncidentStatus::Resolved]);

        Queue::fake();

        $this->postIncident(['request_id' => 'req_reopen']);

        Queue::assertPushed(AnalyzeIncidentWithAiJob::class);
    }

    public function test_repeated_occurrence_does_not_re_analyze_within_interval(): void
    {
        Queue::fake();

        $first = $this->postIncident();
        $incident = Incident::find($first->json('incident_id'));

        IncidentAiAnalysis::factory()->create([
            'incident_id' => $incident->id,
        ]);

        $incident->update([
            'status' => IncidentStatus::Analyzed,
            'last_analyzed_at' => now(),
            'last_analysis_commit_hash' => 'a8f31c2',
        ]);

        Queue::fake();

        $this->postIncident([
            'request_id' => 'req_repeat',
            'occurred_at' => now()->addMinute()->toIso8601String(),
        ]);

        Queue::assertNotPushed(AnalyzeIncidentWithAiJob::class);
    }

    public function test_repeated_occurrence_re_analyzes_with_different_commit_hash(): void
    {
        Queue::fake();

        $first = $this->postIncident();
        $incident = Incident::find($first->json('incident_id'));

        IncidentAiAnalysis::factory()->create(['incident_id' => $incident->id]);
        $incident->update([
            'status' => IncidentStatus::Analyzed,
            'last_analyzed_at' => now(),
            'last_analysis_commit_hash' => 'oldhash1',
        ]);

        Queue::fake();

        $this->postIncident([
            'request_id' => 'req_new_commit',
            'commit_hash' => 'newhash2',
            'occurred_at' => now()->addMinute()->toIso8601String(),
        ]);

        Queue::assertPushed(AnalyzeIncidentWithAiJob::class);
    }

    public function test_ai_analysis_skipped_when_ai_disabled(): void
    {
        Queue::fake();

        $this->project->automationSettings()->update(['ai_enabled' => false]);

        $this->postIncident();

        Queue::assertNotPushed(AnalyzeIncidentWithAiJob::class);
    }

    public function test_ai_analysis_skipped_for_blocked_incident_type(): void
    {
        Queue::fake();

        $this->postIncident(['type' => 'security']);

        Queue::assertNotPushed(AnalyzeIncidentWithAiJob::class);
    }

    public function test_ai_analysis_skipped_without_file_and_line(): void
    {
        Queue::fake();

        $payload = $this->validPayload();
        unset($payload['file'], $payload['line']);

        $this->withToken($this->rawApiKey)->postJson('/api/v1/incidents', $payload);

        Queue::assertNotPushed(AnalyzeIncidentWithAiJob::class);
    }

    public function test_autofix_blocked_for_env_file_in_patch(): void
    {
        $validator = app(PatchSecurityValidatorService::class);

        $patch = "--- a/.env\n+++ b/.env\n@@ -1 +1 @@\n-OLD\n+NEW";

        $result = $validator->validate($patch);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('.env', $result['reason'] ?? '');
    }

    public function test_daily_autofix_limit_blocks_autofix(): void
    {
        $settings = $this->project->automationSettings;
        $settings->update(['max_daily_autofixes' => 1]);

        Incident::factory()->count(1)->create([
            'project_id' => $this->project->id,
            'status' => IncidentStatus::AutofixCommitted,
            'updated_at' => now(),
        ]);

        $incident = Incident::factory()->create([
            'project_id' => $this->project->id,
            'type' => IncidentType::System,
            'severity' => IncidentSeverity::High,
            'file' => 'app/Example.php',
            'line' => 10,
        ]);

        $analysis = IncidentAiAnalysis::factory()->create(['incident_id' => $incident->id]);

        $eligibility = app(IncidentAutomationEligibilityService::class);
        $check = $eligibility->canAutofix($incident, $analysis);

        $this->assertFalse($check['eligible']);
        $this->assertStringContainsString('Daily autofix limit', $check['reason'] ?? '');
    }

    public function test_analysis_job_transitions_status_and_stores_analysis(): void
    {
        Queue::fake([ApplyAutofixPatchJob::class]);

        $response = $this->postIncident();
        $incident = Incident::find($response->json('incident_id'));

        $this->assertDatabaseHas('incident_ai_analyses', [
            'incident_id' => $incident->id,
        ]);

        $incident->refresh();
        $this->assertSame(IncidentStatus::Analyzed, $incident->status);
        $this->assertNotNull($incident->last_analyzed_at);
    }

    public function test_full_autofix_flow_commits_to_autofix_branch(): void
    {
        Queue::fake([ApplyAutofixPatchJob::class]);

        $response = $this->postIncident();
        $incident = Incident::find($response->json('incident_id'));

        Queue::assertPushed(ApplyAutofixPatchJob::class);

        $analysis = $incident->aiAnalyses()->first();
        (new ApplyAutofixPatchJob($incident->id, $analysis->id))->handle(
            app(IncidentAutomationEligibilityService::class),
            app(IncidentAutomationLogService::class),
            app(IncidentStatusService::class),
            app(PatchSecurityValidatorService::class),
            app(GitService::class),
            app(PreCommitValidationService::class),
        );

        $incident->refresh();
        $this->assertSame(IncidentStatus::AutofixCommitted, $incident->status);
        $this->assertSame('autofix', $incident->autofix_branch);
        $this->assertNotNull($incident->autofix_commit_hash);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function postIncident(array $overrides = []): TestResponse
    {
        return $this->withToken($this->rawApiKey)
            ->postJson('/api/v1/incidents', array_merge($this->validPayload(), $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'environment' => 'production',
            'type' => 'system',
            'category' => 'exception',
            'severity' => 'high',
            'module' => 'Inventory',
            'operation' => 'ExampleController@store',
            'message' => 'Trying to access array offset on null',
            'exception_class' => 'ErrorException',
            'file' => 'app/Example.php',
            'line' => 10,
            'stack_trace' => 'Trace...',
            'context' => ['route' => '/api/test'],
            'request_id' => 'req_abc123',
            'commit_hash' => 'a8f31c2',
            'occurred_at' => now()->toIso8601String(),
        ];
    }
}
