<?php

namespace App\Models;

use Database\Factories\ProjectAutomationSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectAutomationSetting extends Model
{
    /** @use HasFactory<ProjectAutomationSettingFactory> */
    use HasFactory;

    protected $fillable = [
        'project_id',
        'ai_enabled',
        'autofix_enabled',
        'allow_critical_autofix',
        'max_daily_autofixes',
        'allowed_incident_types_json',
        'blocked_paths_json',
        'allowed_paths_json',
        'reanalysis_interval_hours',
    ];

    protected function casts(): array
    {
        return [
            'ai_enabled' => 'boolean',
            'autofix_enabled' => 'boolean',
            'allow_critical_autofix' => 'boolean',
            'allowed_incident_types_json' => 'array',
            'blocked_paths_json' => 'array',
            'allowed_paths_json' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return array<int, string>
     */
    public function allowedIncidentTypes(): array
    {
        return $this->allowed_incident_types_json
            ?? config('opscenter.default_allowed_incident_types', []);
    }

    /**
     * @return array<int, string>
     */
    public function blockedPaths(): array
    {
        return array_merge(
            config('opscenter.patch.blocked_paths', []),
            $this->blocked_paths_json ?? [],
        );
    }

    /**
     * @return array<int, string>|null
     */
    public function allowedPaths(): ?array
    {
        return $this->allowed_paths_json;
    }
}
