<?php

namespace App\Enums;

enum AutomationLogStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Skipped = 'skipped';
    case Warning = 'warning';
}
