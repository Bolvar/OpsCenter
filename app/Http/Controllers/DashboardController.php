<?php

namespace App\Http\Controllers;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentOccurrence;
use App\Models\Project;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $openStatuses = collect(IncidentStatus::cases())
            ->reject(fn (IncidentStatus $status) => $status->isClosed())
            ->map(fn (IncidentStatus $status) => $status->value)
            ->values()
            ->all();

        $metrics = [
            'total_incidents' => Incident::count(),
            'open_incidents' => Incident::whereIn('status', $openStatuses)->count(),
            'critical_incidents' => Incident::where('severity', IncidentSeverity::Critical)->count(),
            'by_project' => Project::query()
                ->withCount('incidents')
                ->orderByDesc('incidents_count')
                ->get(),
            'by_severity' => Incident::query()
                ->selectRaw('severity, COUNT(*) as total')
                ->groupBy('severity')
                ->pluck('total', 'severity'),
            'recent_incidents' => Incident::query()
                ->with('project')
                ->latest('last_seen_at')
                ->limit(10)
                ->get(),
            'latest_occurrences' => IncidentOccurrence::query()
                ->with(['incident.project'])
                ->latest('occurred_at')
                ->limit(10)
                ->get(),
        ];

        return view('dashboard', compact('metrics'));
    }
}
