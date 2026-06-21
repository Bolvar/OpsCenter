<?php

namespace App\Enums;

enum IncidentType: string
{
    case System = 'system';
    case Business = 'business';
    case Integration = 'integration';
    case Security = 'security';
    case Automation = 'automation';
    case Database = 'database';
    case Network = 'network';

    public function label(): string
    {
        return match ($this) {
            self::System => 'System',
            self::Business => 'Business',
            self::Integration => 'Integration',
            self::Security => 'Security',
            self::Automation => 'Automation',
            self::Database => 'Database',
            self::Network => 'Network',
        };
    }
}
