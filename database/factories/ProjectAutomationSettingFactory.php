<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectAutomationSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectAutomationSetting>
 */
class ProjectAutomationSettingFactory extends Factory
{
    protected $model = ProjectAutomationSetting::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'ai_enabled' => true,
            'autofix_enabled' => true,
            'allow_critical_autofix' => false,
            'max_daily_autofixes' => 10,
            'allowed_incident_types_json' => ['system', 'database', 'integration', 'automation'],
            'blocked_paths_json' => null,
            'allowed_paths_json' => null,
            'reanalysis_interval_hours' => 24,
        ];
    }

    public function aiOnly(): static
    {
        return $this->state(['autofix_enabled' => false]);
    }

    public function disabled(): static
    {
        return $this->state(['ai_enabled' => false, 'autofix_enabled' => false]);
    }
}
