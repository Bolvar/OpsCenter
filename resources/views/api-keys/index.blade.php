@extends('layouts.app')

@section('title', 'API Keys - ' . $project->name)
@section('heading', 'API Keys')
@section('subheading', $project->name)

@section('content')
    <div class="mb-4">
        <a href="{{ route('projects.show', $project) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Back to project</a>
    </div>

    <form method="POST" action="{{ route('projects.api-keys.store', $project) }}" class="mb-6 max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        <x-form-input label="Key name" name="name" placeholder="Production emitter" required />
        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Generate API Key</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Prefix</th>
                    <th class="px-4 py-3">Last used</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($apiKeys as $apiKey)
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3 font-medium">{{ $apiKey->name }}</td>
                        <td class="px-4 py-3"><code>{{ $apiKey->key_prefix }}...</code></td>
                        <td class="px-4 py-3">{{ $apiKey->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="px-4 py-3">{{ $apiKey->is_active ? 'Active' : 'Revoked' }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($apiKey->is_active)
                                <form method="POST" action="{{ route('projects.api-keys.destroy', [$project, $apiKey]) }}" class="inline" onsubmit="return confirm('Revoke this API key?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-700 hover:underline">Revoke</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No API keys yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
