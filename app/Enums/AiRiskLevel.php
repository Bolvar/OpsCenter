<?php

namespace App\Enums;

enum AiRiskLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function isAutofixAllowed(): bool
    {
        return $this !== self::High;
    }
}
