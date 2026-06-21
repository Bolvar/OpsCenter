<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentOccurrence;
use App\Models\Project;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentApiTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private string $rawApiKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = Project::factory()->create();
        $result = app(ApiKeyService::class)->create($this->project, 'Test Key');
        $this->rawApiKey = $result['raw_key'];
    }

    public function test_it_rejects_requests_without_api_key(): void
    {
        $response = $this->postJson('/api/v1/incidents', []);

        $response->assertUnauthorized()
            ->assertJson(['success' => false]);
    }

    public function test_it_creates_a_new_incident(): void
    {
        $payload = $this->validPayload();

        $response = $this->withToken($this->rawApiKey)
            ->postJson('/api/v1/incidents', $payload);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'status' => 'new',
                'grouped' => false,
            ]);

        $this->assertDatabaseHas('incidents', [
            'project_id' => $this->project->id,
            'environment' => 'production',
            'message' => $payload['message'],
            'occurrences_count' => 1,
        ]);

        $this->assertDatabaseHas('incident_occurrences', [
            'request_id' => 'req_abc123',
        ]);
    }

    public function test_it_groups_duplicate_incidents_by_fingerprint(): void
    {
        $payload = $this->validPayload();

        $first = $this->withToken($this->rawApiKey)->postJson('/api/v1/incidents', $payload);
        $second = $this->withToken($this->rawApiKey)->postJson('/api/v1/incidents', array_merge($payload, [
            'request_id' => 'req_xyz999',
            'occurred_at' => now()->addMinute()->toIso8601String(),
        ]));

        $first->assertCreated()->assertJson(['grouped' => false]);
        $second->assertCreated()->assertJson([
            'grouped' => true,
            'incident_id' => $first->json('incident_id'),
        ]);

        $this->assertDatabaseCount('incidents', 1);
        $this->assertDatabaseCount('incident_occurrences', 2);
        $this->assertDatabaseHas('incidents', [
            'id' => $first->json('incident_id'),
            'occurrences_count' => 2,
        ]);
    }

    public function test_it_reopens_resolved_incidents_on_new_occurrence(): void
    {
        $payload = $this->validPayload();

        $first = $this->withToken($this->rawApiKey)->postJson('/api/v1/incidents', $payload);
        $incidentId = $first->json('incident_id');

        Incident::query()->whereKey($incidentId)->update([
            'status' => IncidentStatus::Resolved,
        ]);

        $response = $this->withToken($this->rawApiKey)->postJson('/api/v1/incidents', array_merge($payload, [
            'request_id' => 'req_reopen',
            'occurred_at' => now()->addMinutes(2)->toIso8601String(),
        ]));

        $response->assertCreated()->assertJson([
            'grouped' => true,
            'status' => IncidentStatus::Reopened->value,
        ]);
    }

    public function test_it_sanitizes_sensitive_context_fields(): void
    {
        $payload = $this->validPayload();
        $payload['context'] = [
            'route' => '/api/stock-movements',
            'password' => 'secret123',
            'authorization' => 'Bearer abc',
        ];

        $this->withToken($this->rawApiKey)->postJson('/api/v1/incidents', $payload);

        $this->assertDatabaseHas('incident_occurrences', [
            'request_id' => 'req_abc123',
        ]);

        $occurrence = IncidentOccurrence::first();
        $this->assertSame('[REDACTED]', $occurrence->context['password']);
        $this->assertSame('[REDACTED]', $occurrence->context['authorization']);
        $this->assertSame('/api/stock-movements', $occurrence->context['route']);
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
            'operation' => 'StockMovementController@store',
            'message' => 'Trying to access array offset on null',
            'exception_class' => 'ErrorException',
            'file' => 'app/Http/Controllers/StockMovementController.php',
            'line' => 87,
            'stack_trace' => 'Trace...',
            'context' => [
                'route' => '/api/stock-movements',
                'method' => 'POST',
                'user_id' => 15,
            ],
            'request_id' => 'req_abc123',
            'correlation_id' => 'order_987',
            'commit_hash' => 'a8f31c2',
            'occurred_at' => '2026-06-21T10:30:00-04:00',
        ];
    }
}
