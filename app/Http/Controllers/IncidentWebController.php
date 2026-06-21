<?php

namespace App\Http\Controllers;

use App\Enums\AutomationLogAction;
use App\Enums\AutomationLogStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Http\Requests\UpdateIncidentStatusRequest;
use App\Jobs\AnalyzeIncidentWithAiJob;
use App\Jobs\ApplyAutofixPatchJob;
use App\Models\Incident;
use App\Models\Project;
use App\Services\IncidentAutomationLogService;
use App\Services\IncidentStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncidentWebController extends Controller
{
    public function __construct(
        private IncidentStatusService $statusService,
        private IncidentAutomationLogService $logService,
    ) {}

    public function index(Request $request): View
    {
        $query = Incident::query()->with('project');

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->integer('project_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->string('severity'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($builder) use ($search) {
                $builder->where('message', 'like', "%{$search}%")
                    ->orWhere('exception_class', 'like', "%{$search}%");
            });
        }

        $incidents = $query->latest('last_seen_at')->paginate(20)->withQueryString();
        $projects = Project::orderBy('name')->get();

        return view('incidents.index', [
            'incidents' => $incidents,
            'projects' => $projects,
            'statuses' => IncidentStatus::cases(),
            'severities' => IncidentSeverity::cases(),
            'types' => IncidentType::cases(),
            'filters' => $request->only(['project_id', 'status', 'severity', 'search']),
        ]);
    }

    public function show(Incident $incident): View
    {
        $incident->load([
            'project.automationSettings',
            'occurrences' => fn ($q) => $q->latest('occurred_at'),
            'events' => fn ($q) => $q->latest('created_at')->with('user'),
            'aiAnalyses' => fn ($q) => $q->latest(),
            'automationLogs' => fn ($q) => $q->latest('created_at'),
        ]);

        $latestOccurrence = $incident->occurrences->first();
        $latestAnalysis = $incident->aiAnalyses->first();

        return view('incidents.show', [
            'incident' => $incident,
            'latestOccurrence' => $latestOccurrence,
            'latestAnalysis' => $latestAnalysis,
            'statuses' => IncidentStatus::manuallySelectable(),
        ]);
    }

    public function updateStatus(UpdateIncidentStatusRequest $request, Incident $incident): RedirectResponse
    {
        $this->statusService->changeStatus(
            $incident,
            IncidentStatus::from($request->validated('status')),
            $request->user(),
            $request->validated('note'),
        );

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Incident status updated.');
    }

    public function retryAnalysis(Incident $incident): RedirectResponse
    {
        $this->logService->log(
            $incident,
            AutomationLogAction::AnalysisQueued,
            AutomationLogStatus::Success,
            'Manual AI analysis retry requested by admin.',
        );

        AnalyzeIncidentWithAiJob::dispatch($incident->id, force: true);

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'AI analysis retry queued.');
    }

    public function retryAutofix(Incident $incident): RedirectResponse
    {
        $analysis = $incident->aiAnalyses()->latest()->first();

        if ($analysis === null) {
            return redirect()
                ->route('incidents.show', $incident)
                ->with('error', 'No AI analysis available to retry autofix.');
        }

        $this->logService->log(
            $incident,
            AutomationLogAction::AutofixQueued,
            AutomationLogStatus::Success,
            'Manual autofix retry requested by admin.',
        );

        ApplyAutofixPatchJob::dispatch($incident->id, $analysis->id, force: true);

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Autofix retry queued.');
    }
}
