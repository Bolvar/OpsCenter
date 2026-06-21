<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ProjectAutomationSetting;
use App\Models\User;
use App\Services\ApiKeyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@opscenter.local')],
            [
                'name' => env('ADMIN_NAME', 'OpsCenter Admin'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
            ],
        );

        $project = Project::query()->updateOrCreate(
            ['code' => 'sample-app'],
            [
                'name' => 'Sample Application',
                'description' => 'Demo project for testing incident ingestion and automation.',
                'is_active' => true,
                'gitlab_url' => env('SAMPLE_GITLAB_URL', 'https://gitlab.example.com'),
                'gitlab_project_id' => env('SAMPLE_GITLAB_PROJECT_ID', '123'),
                'gitlab_repository_url' => env('SAMPLE_GITLAB_REPO_URL'),
                'gitlab_default_branch' => env('SAMPLE_GITLAB_DEFAULT_BRANCH', 'main'),
                'autofix_branch' => 'autofix',
            ],
        );

        ProjectAutomationSetting::query()->updateOrCreate(
            ['project_id' => $project->id],
            [
                'ai_enabled' => (bool) env('SAMPLE_AI_ENABLED', false),
                'autofix_enabled' => (bool) env('SAMPLE_AUTOFIX_ENABLED', false),
                'allow_critical_autofix' => false,
                'max_daily_autofixes' => 10,
                'allowed_incident_types_json' => ['system', 'database', 'integration', 'automation'],
                'reanalysis_interval_hours' => 24,
            ],
        );

        if ($project->apiKeys()->doesntExist()) {
            $result = app(ApiKeyService::class)->create($project, 'Seeder Demo Key');

            $this->command?->warn('Sample API key (save it now): '.$result['raw_key']);
        }
    }
}
