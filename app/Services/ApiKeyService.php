<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectApiKey;
use App\Models\User;
use Illuminate\Support\Str;

class ApiKeyService
{
    public function generateRawKey(): string
    {
        return 'ops_'.Str::random(40);
    }

    public function hashKey(string $rawKey): string
    {
        return hash('sha256', $rawKey);
    }

    public function prefix(string $rawKey): string
    {
        return substr($rawKey, 0, 12);
    }

    /**
     * @return array{api_key: ProjectApiKey, raw_key: string}
     */
    public function create(Project $project, string $name, ?User $creator = null): array
    {
        $rawKey = $this->generateRawKey();

        $apiKey = ProjectApiKey::query()->create([
            'project_id' => $project->id,
            'name' => $name,
            'key_hash' => $this->hashKey($rawKey),
            'key_prefix' => $this->prefix($rawKey),
            'is_active' => true,
            'created_by' => $creator?->id,
        ]);

        return [
            'api_key' => $apiKey,
            'raw_key' => $rawKey,
        ];
    }

    public function findByRawKey(string $rawKey): ?ProjectApiKey
    {
        return ProjectApiKey::query()
            ->with('project')
            ->where('key_hash', $this->hashKey($rawKey))
            ->where('is_active', true)
            ->first();
    }

    public function revoke(ProjectApiKey $apiKey): void
    {
        $apiKey->update(['is_active' => false]);
    }

    public function touchLastUsed(ProjectApiKey $apiKey): void
    {
        $apiKey->update(['last_used_at' => now()]);
    }
}
