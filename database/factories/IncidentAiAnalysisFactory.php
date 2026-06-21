<?php

namespace Database\Factories;

use App\Models\Incident;
use App\Models\IncidentAiAnalysis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncidentAiAnalysis>
 */
class IncidentAiAnalysisFactory extends Factory
{
    protected $model = IncidentAiAnalysis::class;

    public function definition(): array
    {
        $file = 'app/Example.php';

        return [
            'incident_id' => Incident::factory(),
            'probable_cause' => fake()->sentence(),
            'technical_explanation' => fake()->paragraph(),
            'proposed_solution' => fake()->paragraph(),
            'patch' => "--- a/{$file}\n+++ b/{$file}\n@@ -1,1 +1,1 @@\n-old\n+new",
            'risk' => 'low',
            'recommended_tests' => 'Run unit tests.',
            'code_context' => '{"target_file":"app/Example.php"}',
            'success' => true,
        ];
    }
}
