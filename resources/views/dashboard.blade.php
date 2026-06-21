@extends('layouts.app')

@section('title', 'Dashboard - OpsCenter')
@section('heading', 'Dashboard')
@section('subheading', 'Overview of incident activity across projects')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-metric-card title="Total Incidents" :value="$metrics['total_incidents']" />
        <x-metric-card title="Open Incidents" :value="$metrics['open_incidents']" />
        <x-metric-card title="Critical Incidents" :value="$metrics['critical_incidents']" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Incidents by Project</h2>
            <div class="mt-4 space-y-2">
                @forelse ($metrics['by_project'] as $project)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm">
                        <span>{{ $project->name }}</span>
                        <span class="font-medium">{{ $project->incidents_count }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No projects yet.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Incidents by Severity</h2>
            <div class="mt-4 space-y-2">
                @forelse ($metrics['by_severity'] as $severity => $total)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm">
                        <x-severity-badge :severity="$severity" />
                        <span class="font-medium">{{ $total }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No incidents yet.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-semibold">Recent Incidents</h2>
                <a href="{{ route('incidents.index') }}" class="text-sm text-slate-600 hover:text-slate-900">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-slate-500">
                        <tr>
                            <th class="pb-2 pr-4">Project</th>
                            <th class="pb-2 pr-4">Severity</th>
                            <th class="pb-2 pr-4">Status</th>
                            <th class="pb-2">Last seen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($metrics['recent_incidents'] as $incident)
                            <tr class="border-t border-slate-100">
                                <td class="py-2 pr-4">{{ $incident->project->name }}</td>
                                <td class="py-2 pr-4"><x-severity-badge :severity="$incident->severity" /></td>
                                <td class="py-2 pr-4"><x-status-badge :status="$incident->status" /></td>
                                <td class="py-2">{{ $incident->last_seen_at?->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-slate-500">No incidents yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold">Latest Occurrences</h2>
            <div class="space-y-3">
                @forelse ($metrics['latest_occurrences'] as $occurrence)
                    <div class="rounded-lg border border-slate-100 px-3 py-3 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('incidents.show', $occurrence->incident) }}" class="font-medium text-slate-900 hover:underline">
                                #{{ $occurrence->incident_id }}
                            </a>
                            <span class="text-slate-500">{{ $occurrence->occurred_at->diffForHumans() }}</span>
                        </div>
                        <p class="mt-1 text-slate-600">{{ $occurrence->incident->project->name ?? 'Unknown' }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No occurrences yet.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
