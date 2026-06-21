<?php

namespace App\DTOs;

readonly class AiAnalysisResultDTO
{
    public function __construct(
        public string $probableCause,
        public string $technicalExplanation,
        public string $proposedSolution,
        public ?string $patch,
        public string $risk,
        public string $recommendedTests,
        public bool $success = true,
        public ?string $errorMessage = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'probable_cause' => $this->probableCause,
            'technical_explanation' => $this->technicalExplanation,
            'proposed_solution' => $this->proposedSolution,
            'patch' => $this->patch,
            'risk' => $this->risk,
            'recommended_tests' => $this->recommendedTests,
            'success' => $this->success,
            'error_message' => $this->errorMessage,
        ];
    }
}
