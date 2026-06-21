<?php

namespace App\Enums;

enum IncidentEventType: string
{
    case Created = 'created';
    case OccurrenceAdded = 'occurrence_added';
    case StatusChanged = 'status_changed';
    case Reopened = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Created',
            self::OccurrenceAdded => 'Occurrence Added',
            self::StatusChanged => 'Status Changed',
            self::Reopened => 'Reopened',
        };
    }
}
