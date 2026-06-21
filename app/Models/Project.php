<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
        'gitlab_url',
        'gitlab_project_id',
        'gitlab_repository_url',
        'gitlab_default_branch',
        'gitlab_token_encrypted',
        'autofix_branch',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ProjectApiKey::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function automationSettings(): HasOne
    {
        return $this->hasOne(ProjectAutomationSetting::class);
    }

    public function hasRepositoryConfigured(): bool
    {
        return filled($this->gitlab_repository_url);
    }

    public function setGitlabToken(?string $token): void
    {
        $this->gitlab_token_encrypted = $token !== null ? encrypt($token) : null;
    }

    public function getGitlabToken(): ?string
    {
        if ($this->gitlab_token_encrypted === null) {
            return null;
        }

        return decrypt($this->gitlab_token_encrypted);
    }
}
