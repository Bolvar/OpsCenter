<?php

namespace Database\Factories;

use App\Enums\IncidentEventType;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncidentEvent>
 */
class IncidentEventFactory extends Factory
{
    protected $model = IncidentEvent::class;

    public function definition(): array
    {
        return [
            'incident_id' => Incident::factory(),
            'user_id' => null,
            'event_type' => IncidentEventType::Created,
            'from_status' => null,
            'to_status' => IncidentStatus::New,
            'payload' => null,
            'created_at' => now(),
        ];
    }
}
