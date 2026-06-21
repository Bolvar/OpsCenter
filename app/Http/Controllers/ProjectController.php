<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::query()->withCount(['incidents', 'apiKeys'])->latest()->paginate(15);

        return view('projects.index', compact('projects'));
    }

    public function create(): View
    {
        return view('projects.create');
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = Project::query()->create($request->validated());

        Log::info('Project created', [
            'project_id' => $project->id,
            'user_id' => $request->user()?->id,
        ]);

        return redirect()->route('projects.show', $project)->with('success', 'Project created successfully.');
    }

    public function show(Project $project): View
    {
        $project->loadCount(['incidents', 'apiKeys']);

        return view('projects.show', compact('project'));
    }

    public function edit(Project $project): View
    {
        return view('projects.edit', compact('project'));
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        Log::info('Project updated', [
            'project_id' => $project->id,
            'user_id' => $request->user()?->id,
        ]);

        return redirect()->route('projects.show', $project)->with('success', 'Project updated successfully.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $projectId = $project->id;
        $project->delete();

        Log::info('Project deleted', [
            'project_id' => $projectId,
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('projects.index')->with('success', 'Project deleted successfully.');
    }
}
