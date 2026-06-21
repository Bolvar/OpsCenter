<?php

namespace App\Services\Ai;

use App\Contracts\AiAnalysisService;
use App\DTOs\AiAnalysisResultDTO;
use App\DTOs\CodeContextDTO;
use App\Models\Incident;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiCompatibleAiAnalysisService implements AiAnalysisService
{
    public function analyze(Incident $incident, CodeContextDTO $codeContext): AiAnalysisResultDTO
    {
        $apiKey = config('opscenter.ai.api_key');
        $baseUrl = rtrim(config('opscenter.ai.base_url'), '/');
        $model = config('opscenter.ai.model');

        if (blank($apiKey)) {
            return new AiAnalysisResultDTO(
                probableCause: '',
                technicalExplanation: '',
                proposedSolution: '',
                patch: null,
                risk: 'high',
                recommendedTests: '',
                success: false,
                errorMessage: 'AI API key is not configured.',
            );
        }

        $prompt = $this->buildPrompt($incident, $codeContext);

        try {
            $response = Http::timeout(config('opscenter.ai.timeout', 120))
                ->withToken($apiKey)
                ->post("{$baseUrl}/chat/completions", [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are a senior software engineer analyzing production incidents. Respond ONLY with valid JSON containing keys: probable_cause, technical_explanation, proposed_solution, patch (unified diff or null), risk (low|medium|high), recommended_tests.',
                        ],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException('AI API request failed: '.$response->body());
            }

            $content = $response->json('choices.0.message.content');
            $parsed = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

            return new AiAnalysisResultDTO(
                probableCause: $parsed['probable_cause'] ?? '',
                technicalExplanation: $parsed['technical_explanation'] ?? '',
                proposedSolution: $parsed['proposed_solution'] ?? '',
                patch: $parsed['patch'] ?? null,
                risk: $parsed['risk'] ?? 'medium',
                recommendedTests: $parsed['recommended_tests'] ?? '',
            );
        } catch (\Throwable $e) {
            Log::error('AI analysis failed', [
                'incident_id' => $incident->id,
                'error' => $e->getMessage(),
            ]);

            return new AiAnalysisResultDTO(
                probableCause: '',
                technicalExplanation: '',
                proposedSolution: '',
                patch: null,
                risk: 'high',
                recommendedTests: '',
                success: false,
                errorMessage: $e->getMessage(),
            );
        }
    }

    private function buildPrompt(Incident $incident, CodeContextDTO $codeContext): string
    {
        return implode("\n\n", [
            'Analyze this production incident and propose a minimal safe fix as a unified diff patch.',
            'Incident message: '.$incident->message,
            'Exception: '.($incident->exception_class ?? 'N/A'),
            'Location: '.$incident->file.':'.$incident->line,
            'Type: '.$incident->type->value,
            'Severity: '.$incident->severity->value,
            'Code context:',
            $codeContext->snippet,
        ]);
    }
}
