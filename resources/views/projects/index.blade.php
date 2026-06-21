@extends('layouts.app')

@section('title', 'Projects - OpsCenter')
@section('heading', 'Projects')
@section('subheading', 'Manage emitting systems and API keys')

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('projects.create') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
            New Project
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Incidents</th>
                    <th class="px-4 py-3">API Keys</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $project)
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3 font-medium">{{ $project->name }}</td>
                        <td class="px-4 py-3"><code>{{ $project->code }}</code></td>
                        <td class="px-4 py-3">{{ $project->incidents_count }}</td>
                        <td class="px-4 py-3">{{ $project->api_keys_count }}</td>
                        <td class="px-4 py-3">
                            <span class="{{ $project->is_active ? 'text-emerald-700' : 'text-slate-500' }}">
                                {{ $project->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('projects.show', $project) }}" class="text-slate-700 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No projects yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $projects->links() }}</div>
@endsection
