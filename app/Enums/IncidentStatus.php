<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case New = 'new';
    case QueuedForAnalysis = 'queued_for_analysis';
    case Analyzing = 'analyzing';
    case Analyzed = 'analyzed';
    case AutofixQueued = 'autofix_queued';
    case AutofixApplying = 'autofix_applying';
    case AutofixCommitted = 'autofix_committed';
    case AutofixFailed = 'autofix_failed';
    case Resolved = 'resolved';
    case Ignored = 'ignored';
    case Reopened = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::QueuedForAnalysis => 'Queued for Analysis',
            self::Analyzing => 'Analyzing',
            self::Analyzed => 'Analyzed',
            self::AutofixQueued => 'Autofix Queued',
            self::AutofixApplying => 'Autofix Applying',
            self::AutofixCommitted => 'Autofix Committed',
            self::AutofixFailed => 'Autofix Failed',
            self::Resolved => 'Resolved',
            self::Ignored => 'Ignored',
            self::Reopened => 'Reopened',
        };
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Resolved, self::Ignored], true);
    }

    public function isAutomationActive(): bool
    {
        return in_array($this, [
            self::QueuedForAnalysis,
            self::Analyzing,
            self::AutofixQueued,
            self::AutofixApplying,
        ], true);
    }

    /**
     * @return array<int, self>
     */
    public static function manuallySelectable(): array
    {
        return [
            self::Resolved,
            self::Ignored,
        ];
    }
}
