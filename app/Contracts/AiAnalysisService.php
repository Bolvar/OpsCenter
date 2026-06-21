<?php

namespace App\Contracts;

use App\DTOs\AiAnalysisResultDTO;
use App\DTOs\CodeContextDTO;
use App\Models\Incident;

interface AiAnalysisService
{
    public function analyze(Incident $incident, CodeContextDTO $codeContext): AiAnalysisResultDTO;
}
