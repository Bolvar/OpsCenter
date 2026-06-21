<?php

namespace App\Http\Controllers\Api;

use App\DTOs\IncidentPayloadDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreIncidentRequest;
use App\Models\Project;
use App\Services\IncidentIngestionService;
use Illuminate\Http\JsonResponse;

class IncidentController extends Controller
{
    public function __construct(private IncidentIngestionService $ingestionService) {}

    public function store(StoreIncidentRequest $request): JsonResponse
    {
        /** @var Project $project */
        $project = $request->attributes->get('project');

        $payload = IncidentPayloadDTO::fromArray($request->validated());
        $result = $this->ingestionService->ingest($project, $payload);

        return response()->json($result->toArray(), 201);
    }
}
