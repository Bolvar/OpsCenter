<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\IncidentAiAnalysis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_incident_detail_shows_openai_reasoning_when_available(): void
    {
        $user = User::factory()->create();
        $incident = Incident::factory()->create();
        $reasoning = 'The null access happens because the repository returns null when the record is missing.';

        IncidentAiAnalysis::factory()->create([
            'incident_id' => $incident->id,
            'technical_explanation' => $reasoning,
            'model_used' => 'gpt-4o-mini',
        ]);

        $response = $this->actingAs($user)->get(route('incidents.show', $incident));

        $response->assertOk()
            ->assertSee('OpenAI Reasoning')
            ->assertSee($reasoning)
            ->assertSee('gpt-4o-mini');
    }

    public function test_incident_detail_handles_missing_reasoning_gracefully(): void
    {
        $user = User::factory()->create();
        $incident = Incident::factory()->create();

        IncidentAiAnalysis::factory()->create([
            'incident_id' => $incident->id,
            'technical_explanation' => null,
        ]);

        $response = $this->actingAs($user)->get(route('incidents.show', $incident));

        $response->assertOk()
            ->assertSee('OpenAI Reasoning')
            ->assertSee('No reasoning was returned for this analysis.');
    }

    public function test_incident_detail_shows_empty_analysis_state(): void
    {
        $user = User::factory()->create();
        $incident = Incident::factory()->create();

        $response = $this->actingAs($user)->get(route('incidents.show', $incident));

        $response->assertOk()
            ->assertSee('AI Analysis')
            ->assertSee('No AI analysis has been run for this incident yet.');
    }
}
