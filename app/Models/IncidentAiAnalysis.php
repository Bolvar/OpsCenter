<?php

namespace App\Models;

use App\Enums\AiRiskLevel;
use Database\Factories\IncidentAiAnalysisFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentAiAnalysis extends Model
{
    /** @use HasFactory<IncidentAiAnalysisFactory> */
    use HasFactory;

    protected $fillable = [
        'incident_id',
        'probable_cause',
        'technical_explanation',
        'proposed_solution',
        'patch',
        'risk',
        'recommended_tests',
        'code_context',
        'commit_hash_used',
        'branch_used',
        'model_used',
        'success',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'success' => 'boolean',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function riskLevel(): ?AiRiskLevel
    {
        return $this->risk ? AiRiskLevel::tryFrom($this->risk) : null;
    }

    public function hasValidPatch(): bool
    {
        return $this->success
            && filled($this->patch)
            && str_contains($this->patch, '---')
            && str_contains($this->patch, '+++');
    }
}
