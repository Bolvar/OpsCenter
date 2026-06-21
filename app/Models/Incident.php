<?php

namespace App\Models;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    protected $fillable = [
        'project_id',
        'fingerprint',
        'environment',
        'type',
        'category',
        'severity',
        'module',
        'operation',
        'message',
        'normalized_message',
        'exception_class',
        'file',
        'line',
        'status',
        'occurrences_count',
        'first_seen_at',
        'last_seen_at',
        'last_analyzed_at',
        'last_analysis_commit_hash',
        'autofix_branch',
        'autofix_commit_hash',
        'autofix_push_result',
    ];

    protected function casts(): array
    {
        return [
            'type' => IncidentType::class,
            'severity' => IncidentSeverity::class,
            'status' => IncidentStatus::class,
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_analyzed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(IncidentOccurrence::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(IncidentEvent::class);
    }

    public function latestOccurrence(): HasMany
    {
        return $this->occurrences()->latest('occurred_at')->limit(1);
    }

    public function isOpen(): bool
    {
        return ! $this->status->isClosed();
    }

    public function aiAnalyses(): HasMany
    {
        return $this->hasMany(IncidentAiAnalysis::class);
    }

    public function latestAiAnalysis(): HasMany
    {
        return $this->aiAnalyses()->latest()->limit(1);
    }

    public function automationLogs(): HasMany
    {
        return $this->hasMany(IncidentAutomationLog::class);
    }

    public function hasFileAndLine(): bool
    {
        return filled($this->file) && filled($this->line);
    }
}
