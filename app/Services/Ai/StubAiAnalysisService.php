<?php

namespace App\Services\Ai;

use App\Contracts\AiAnalysisService;
use App\DTOs\AiAnalysisResultDTO;
use App\DTOs\CodeContextDTO;
use App\Models\Incident;

class StubAiAnalysisService implements AiAnalysisService
{
    public function analyze(Incident $incident, CodeContextDTO $codeContext): AiAnalysisResultDTO
    {
        $file = $codeContext->targetFile;
        $line = $codeContext->targetLine;

        $patch = <<<PATCH
--- a/{$file}
+++ b/{$file}
@@ -{$line},1 +{$line},1 @@
-        // TODO: fix null access
+        // Autofix: guard against null access at line {$line}
PATCH;

        return new AiAnalysisResultDTO(
            probableCause: 'Null or undefined value accessed at the reported location.',
            technicalExplanation: "The exception at {$file}:{$line} indicates an attempt to access a property or offset on a null value.",
            proposedSolution: 'Add a null check or default value before accessing the property at the reported line.',
            patch: $patch,
            risk: 'low',
            recommendedTests: 'Run unit tests covering the affected code path and verify the null case is handled.',
        );
    }
}
