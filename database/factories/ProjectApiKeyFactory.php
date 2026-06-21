<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectApiKey;
use App\Models\User;
use App\Services\ApiKeyService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectApiKey>
 */
class ProjectApiKeyFactory extends Factory
{
    protected $model = ProjectApiKey::class;

    public function definition(): array
    {
        $service = app(ApiKeyService::class);
        $rawKey = $service->generateRawKey();

        return [
            'project_id' => Project::factory(),
            'name' => fake()->words(2, true),
            'key_hash' => $service->hashKey($rawKey),
            'key_prefix' => $service->prefix($rawKey),
            'is_active' => true,
            'created_by' => User::factory(),
        ];
    }
}
