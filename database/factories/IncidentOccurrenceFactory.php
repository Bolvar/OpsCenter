<?php

namespace Database\Factories;

use App\Models\Incident;
use App\Models\IncidentOccurrence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncidentOccurrence>
 */
class IncidentOccurrenceFactory extends Factory
{
    protected $model = IncidentOccurrence::class;

    public function definition(): array
    {
        return [
            'incident_id' => Incident::factory(),
            'stack_trace' => fake()->paragraph(),
            'context' => ['route' => '/api/example', 'method' => 'POST'],
            'request_id' => 'req_'.fake()->uuid(),
            'correlation_id' => 'corr_'.fake()->uuid(),
            'commit_hash' => fake()->sha1(),
            'occurred_at' => now(),
        ];
    }
}
