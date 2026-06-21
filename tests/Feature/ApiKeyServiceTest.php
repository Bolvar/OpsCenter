<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiKeyServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_hashes_and_finds_api_keys(): void
    {
        $project = Project::factory()->create();
        $service = app(ApiKeyService::class);

        $result = $service->create($project, 'Primary');
        $found = $service->findByRawKey($result['raw_key']);

        $this->assertNotNull($found);
        $this->assertTrue($found->is($result['api_key']));
        $this->assertSame($project->id, $found->project_id);
    }

    public function test_it_only_shows_hashed_key_in_database(): void
    {
        $project = Project::factory()->create();
        $service = app(ApiKeyService::class);
        $result = $service->create($project, 'Primary');

        $this->assertDatabaseMissing('project_api_keys', [
            'key_hash' => $result['raw_key'],
        ]);

        $this->assertDatabaseHas('project_api_keys', [
            'id' => $result['api_key']->id,
            'key_hash' => $service->hashKey($result['raw_key']),
        ]);
    }

    public function test_it_revokes_api_keys(): void
    {
        $project = Project::factory()->create();
        $service = app(ApiKeyService::class);
        $result = $service->create($project, 'Primary');

        $service->revoke($result['api_key']);

        $this->assertNull($service->findByRawKey($result['raw_key']));
    }
}
