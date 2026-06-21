@extends('layouts.app')

@section('title', 'Incidents - OpsCenter')
@section('heading', 'Incidents')
@section('subheading', 'Grouped incident records across all projects')

@section('content')
    <form method="GET" class="mb-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-4">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Project</label>
            <select name="project_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">All projects</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected(($filters['project_id'] ?? '') == $project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Severity</label>
            <select name="severity" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">All severities</option>
                @foreach ($severities as $severity)
                    <option value="{{ $severity->value }}" @selected(($filters['severity'] ?? '') === $severity->value)>{{ $severity->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Search</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Message or exception" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="md:col-span-4">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Filter</button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-4 py-3">Project</th>
                    <th class="px-4 py-3">Environment</th>
                    <th class="px-4 py-3">Severity</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Message</th>
                    <th class="px-4 py-3">Count</th>
                    <th class="px-4 py-3">First seen</th>
                    <th class="px-4 py-3">Last seen</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($incidents as $incident)
                    <tr class="border-t border-slate-100 hover:bg-slate-50">
                        <td class="px-4 py-3">{{ $incident->project->name }}</td>
                        <td class="px-4 py-3">{{ $incident->environment }}</td>
                        <td class="px-4 py-3"><x-severity-badge :severity="$incident->severity" /></td>
                        <td class="px-4 py-3"><x-status-badge :status="$incident->status" /></td>
                        <td class="px-4 py-3">{{ $incident->type->label() }}</td>
                        <td class="max-w-xs truncate px-4 py-3">
                            <a href="{{ route('incidents.show', $incident) }}" class="hover:underline">{{ $incident->message }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $incident->occurrences_count }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $incident->first_seen_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $incident->last_seen_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-slate-500">No incidents found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $incidents->links() }}</div>
@endsection
