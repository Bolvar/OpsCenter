@extends('layouts.app')

@section('title', $project->name . ' - OpsCenter')
@section('heading', $project->name)
@section('subheading', 'Project details and API key management')

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-metric-card title="Incidents" :value="$project->incidents_count" />
        <x-metric-card title="API Keys" :value="$project->api_keys_count" />
        <x-metric-card title="Status" :value="$project->is_active ? 'Active' : 'Inactive'" />
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-slate-500">Code</dt>
                <dd class="font-medium"><code>{{ $project->code }}</code></dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Created</dt>
                <dd class="font-medium">{{ $project->created_at->format('Y-m-d H:i') }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-sm text-slate-500">Description</dt>
                <dd class="font-medium">{{ $project->description ?: '—' }}</dd>
            </div>
        </dl>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('projects.edit', $project) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Edit</a>
            <a href="{{ route('projects.api-keys.index', $project) }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Manage API Keys</a>
            <form method="POST" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm('Delete this project?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm text-red-700">Delete</button>
            </form>
        </div>
    </div>
@endsection
