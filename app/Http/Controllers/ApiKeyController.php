<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApiKeyRequest;
use App\Models\Project;
use App\Models\ProjectApiKey;
use App\Services\ApiKeyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ApiKeyController extends Controller
{
    public function __construct(private ApiKeyService $apiKeyService) {}

    public function index(Project $project): View
    {
        $apiKeys = $project->apiKeys()->with('creator')->latest()->get();

        return view('api-keys.index', compact('project', 'apiKeys'));
    }

    public function store(StoreApiKeyRequest $request, Project $project): RedirectResponse
    {
        $result = $this->apiKeyService->create($project, $request->validated('name'), $request->user());

        Log::info('API key created', [
            'project_id' => $project->id,
            'api_key_id' => $result['api_key']->id,
            'user_id' => $request->user()?->id,
        ]);

        return redirect()
            ->route('projects.api-keys.index', $project)
            ->with('success', 'API key created successfully.')
            ->with('raw_api_key', $result['raw_key']);
    }

    public function destroy(Project $project, ProjectApiKey $apiKey): RedirectResponse
    {
        abort_unless($apiKey->project_id === $project->id, 404);

        $this->apiKeyService->revoke($apiKey);

        Log::info('API key revoked', [
            'project_id' => $project->id,
            'api_key_id' => $apiKey->id,
            'user_id' => auth()->id(),
        ]);

        return redirect()
            ->route('projects.api-keys.index', $project)
            ->with('success', 'API key revoked successfully.');
    }
}
