<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_login_and_view_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }

    public function test_admin_can_create_project_and_api_key(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/projects', [
                'name' => 'Inventory API',
                'code' => 'inventory-api',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $project = Project::where('code', 'inventory-api')->first();
        $this->assertNotNull($project);

        $response = $this->actingAs($user)
            ->post(route('projects.api-keys.store', $project), [
                'name' => 'Production',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('raw_api_key');
        $this->assertCount(1, $project->fresh()->apiKeys);
    }
}
