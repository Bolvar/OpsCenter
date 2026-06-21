<?php

namespace Database\Factories;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Models\Incident;
use App\Models\Project;
use App\Services\FingerprintService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    protected $model = Incident::class;

    public function definition(): array
    {
        $message = fake()->sentence();
        $project = Project::factory();
        $fingerprintService = app(FingerprintService::class);

        return [
            'project_id' => $project,
            'fingerprint' => fn (array $attributes) => $fingerprintService->generate(
                projectId: is_object($attributes['project_id']) ? $attributes['project_id']->id : $attributes['project_id'],
                environment: 'production',
                type: IncidentType::System->value,
                exceptionClass: 'ErrorException',
                file: 'app/Example.php',
                line: 10,
                message: $message,
            ),
            'environment' => 'production',
            'type' => IncidentType::System,
            'category' => 'exception',
            'severity' => IncidentSeverity::High,
            'module' => 'Inventory',
            'operation' => 'ExampleController@store',
            'message' => $message,
            'normalized_message' => $fingerprintService->normalizeMessage($message),
            'exception_class' => 'ErrorException',
            'file' => 'app/Example.php',
            'line' => 10,
            'status' => IncidentStatus::New,
            'occurrences_count' => 1,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ];
    }
}
